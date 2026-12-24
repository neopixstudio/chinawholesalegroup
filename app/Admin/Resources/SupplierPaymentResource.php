<?php

namespace App\Admin\Resources;

use App\Accounting\Ledger;
use App\Admin\Column;
use App\Admin\Field;
use App\Admin\Resource;
use App\Models\Account;
use App\Models\PurchaseOrder;
use App\Models\SupplierPayment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use App\Support\Currencies;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class SupplierPaymentResource extends Resource
{
    public static string $uri = 'inventory/supplier-payments';
    public static string $model = SupplierPayment::class;
    public static string $title = 'Supplier Payments';
    public static string $singular = 'Supplier payment';
    public static string $subtitle = 'Money paid to suppliers. Each payment reduces what you owe them.';
    public static array $search = ['reference', 'notes'];

    public function fields(): array
    {
        return [
            Field::belongsTo('supplier_id', 'Supplier', Options::suppliers())->required(),
            Field::belongsTo('purchase_order_id', 'Purchase order', fn () => PurchaseOrder::with('supplier:id,name')->whereIn('status', ['ordered', 'received'])->latest()->get()
                ->mapWithKeys(fn ($order) => [$order->id => "{$order->number} — {$order->supplier->name} (৳" . number_format($order->total) . ')'])->all())
                ->help('Optional'),
            Field::date('date', 'Date')->required()->default(now()->toDateString()),
            Field::select('currency', 'Paid in', fn () => Currencies::options())->required()->default('BDT'),
            Field::money('foreign_amount', 'Amount in that currency')->help('For CNY/USD payments; the BDT amount is worked out from the rate'),
            Field::number('exchange_rate', 'Exchange rate to BDT')->rules(['gt:0'])->help('Leave empty to use the latest rate'),
            Field::money('amount', 'Amount (৳)')->help('Required for BDT payments'),
            Field::belongsTo('paid_from_account_id', 'Paid from', Options::moneyAccounts())->required(),
            Field::text('reference', 'Reference / transaction ID'),
            Field::textarea('notes', 'Notes'),
        ];
    }

    public function fill(Model $model, array $data, Request $request): void
    {
        parent::fill($model, $data, $request);

        if ($model->currency === Currencies::base()) {
            if (! (float) $model->amount) {
                throw ValidationException::withMessages(['amount' => 'Enter the amount paid.']);
            }
            $model->exchange_rate = 1;
            $model->foreign_amount = null;
        } else {
            if (! (float) $model->foreign_amount) {
                throw ValidationException::withMessages(['foreign_amount' => "Enter the amount paid in {$model->currency}."]);
            }
            $model->exchange_rate = (float) ($data['exchange_rate'] ?? 0) ?: Currencies::rate($model->currency, $model->date);
            $model->amount = round((float) $model->foreign_amount * $model->exchange_rate, 2);
        }
    }

    public function afterSave(Model $model, array $data): void
    {
        $model->load('purchaseOrder');
        $paid = (float) $model->amount;
        $relief = $model->payableRelief();
        $difference = round($relief - $paid, 2);

        Ledger::clear($model, 'supplier_payment');
        Ledger::post('supplier_payment', 'Payment to ' . $model->supplier->name . ($model->purchaseOrder ? " for {$model->purchaseOrder->number}" : ''), [
            [Account::PAYABLE, $relief, 0],
            [$model->paid_from_account_id, 0, $paid],
            // Paying less than booked is an exchange gain; more is a loss.
            [Account::FX_GAIN, 0, max($difference, 0)],
            [Account::FX_LOSS, max(-$difference, 0), 0],
        ], $model, $model->date);
    }

    public function columns(): array
    {
        return [
            Column::make('date', 'Date', 'date'),
            Column::make('supplier.name', 'Supplier'),
            Column::make('purchaseOrder.number', 'Purchase order'),
            Column::make('paidFrom.name', 'Paid from'),
            Column::make('reference', 'Reference'),
            Column::make('foreign', 'Paid')->value(fn ($payment) => $payment->foreign_amount ? $payment->currency . ' ' . number_format((float) $payment->foreign_amount, 2) . ' @ ' . (float) $payment->exchange_rate : null),
            Column::make('amount', 'Amount (BDT)', 'money'),
        ];
    }

    public function filters(): array
    {
        return ['supplier_id' => ['All suppliers', (Options::suppliers())()]];
    }

    public function query(): Builder
    {
        return static::$model::query()->with(['supplier:id,name', 'purchaseOrder:id,number', 'paidFrom:id,name'])->latest('date')->latest('id');
    }
}
