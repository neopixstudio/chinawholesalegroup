<?php

namespace App\Admin\Resources;

use App\Admin\Column;
use App\Admin\Field;
use App\Admin\Resource;
use App\Models\Order;
use App\Models\Payment;
use App\Rules\UniqueTransactionId;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class PaymentResource extends Resource
{
    public static string $uri = 'payments/transactions';
    public static string $model = Payment::class;
    public static string $title = 'Transactions';
    public static string $singular = 'Transaction';
    public static string $subtitle = 'Payments and refunds received against orders';
    public static array $search = ['transaction_id', 'description'];

    public const STATUSES = ['pending' => 'Pending', 'completed' => 'Completed', 'failed' => 'Failed', 'refunded' => 'Refunded'];

    public function fields(): array
    {
        return [
            Field::belongsTo('order_id', 'Order', fn () => Order::latest()->limit(500)->get()
                ->mapWithKeys(fn ($order) => [$order->id => "{$order->order_number} — {$order->customer_name}"])->all())->required(),
            Field::select('payment_channel', 'Payment method', Options::paymentChannels())->required(),
            Field::text('transaction_id', 'Transaction ID'),
            Field::money('amount', 'Amount (৳)')->required(),
            Field::datetime('paid_at', 'Paid at')->required()->defaultNow(config('app.shop_timezone'))
                // A few minutes' grace for a browser clock that runs fast.
                ->rules(['before_or_equal:' . now(config('app.shop_timezone'))->addMinutes(5)->format('Y-m-d\TH:i')])
                ->help('When the money was received or refunded, in shop time'),
            Field::select('type', 'Type', ['payment' => 'Payment', 'refund' => 'Refund'])->required()->default('payment'),
            // Completed counts as money received, so it is only reached through the Verify action.
            Field::select('status', 'Status', Arr::except(self::STATUSES, 'completed'))->required()->default('pending')
                ->help('To mark it Completed, save it and use Verify in the list'),
            Field::textarea('description', 'Note'),
        ];
    }

    public function rules(?Model $model): array
    {
        return ['transaction_id' => ['nullable', 'string', 'max:255', new UniqueTransactionId('payment_channel', $model?->id)]];
    }

    public function fill(Model $model, array $data, Request $request): void
    {
        // Entered in shop time, stored in UTC. An unchanged value keeps its seconds.
        $data['paid_at'] = $model->paidAtLocal()?->format('Y-m-d\TH:i') === $data['paid_at']
            ? $model->paid_at
            : Carbon::parse($data['paid_at'], config('app.shop_timezone'))->utc();

        parent::fill($model, $data, $request);
        $model->user_id = $model->order_id ? Order::find($model->order_id)?->user_id : null;
    }

    /** Verified transactions lock; reopening one sends it back through verification. */
    public function editable(Model $model): bool
    {
        return $model->status !== 'completed';
    }

    public function actions(): array
    {
        return [
            'verify' => ['Verify', 'Have you checked that this money actually moved, and that the amount, order and transaction ID match? The transaction will be marked Completed and counted on the order.'],
            'reopen' => ['Reopen', 'Set this transaction back to Pending? It will stop counting on the order until it is verified again.'],
        ];
    }

    public function actionsFor(Model $model): array
    {
        return match ($model->status) {
            'pending' => $model->order_id ? ['verify'] : [],
            'completed' => ['reopen'],
            default => [],
        };
    }

    public function runAction(string $action, Model $model): string
    {
        DB::transaction(function () use ($action, $model) {
            $from = $model->status;
            $model->update(['status' => $action === 'verify' ? 'completed' : 'pending']);
            $model->log($action === 'verify' ? 'verified' : 'reopened', [
                'from' => ['status' => $from],
                'to' => ['status' => $model->status],
                ...$model->only(['transaction_id', 'amount', 'type']),
            ]);
        });

        return $action === 'verify' ? 'Transaction verified and marked Completed.' : 'Transaction set back to Pending.';
    }

    public function formValues(Model $model): array
    {
        return ['paid_at' => $model->paidAtLocal()?->format('Y-m-d\TH:i')] + parent::formValues($model);
    }

    public function columns(): array
    {
        return [
            Column::make('transaction_id', 'Transaction ID', 'code'),
            Column::make('order.order_number', 'Order'),
            Column::make('payment_channel', 'Method'),
            Column::make('amount', 'Amount', 'money'),
            Column::make('type', 'Type', 'badge'),
            Column::make('status', 'Status', 'badge'),
            Column::make('paid_at', 'Paid at', 'datetime')->value(fn ($payment) => $payment->paidAtLocal()),
        ];
    }

    public function filters(): array
    {
        return [
            'status' => ['All statuses', self::STATUSES],
            'payment_channel' => ['All methods', (Options::paymentChannels())()],
        ];
    }

    public function query(): Builder
    {
        return parent::query()->with('order:id,order_number');
    }
}
