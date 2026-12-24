<?php

namespace App\Admin\Resources;

use App\Admin\Column;
use App\Admin\Field;
use App\Admin\Resource;
use App\Admin\Resources\Concerns\HandlesPayoutRequests;
use App\Models\Affiliate;
use App\Models\AffiliatePayout;
use Illuminate\Database\Eloquent\Builder;

class AffiliatePayoutResource extends Resource
{
    use HandlesPayoutRequests;

    public static string $uri = 'affiliates/payouts';
    public static string $model = AffiliatePayout::class;
    public static string $title = 'Affiliate Payouts';
    public static string $singular = 'Payout';
    public static string $subtitle = 'Commission payouts requested by affiliates';
    public static array $search = ['transaction_id', 'payment_channel'];

    public function fields(): array
    {
        return [
            Field::belongsTo('affiliate_id', 'Affiliate', fn () => Affiliate::orderBy('name')->get()
                ->mapWithKeys(fn ($affiliate) => [$affiliate->id => "{$affiliate->name} ({$affiliate->code})"])->all())->required()->wide(),
            Field::money('amount', 'Amount (৳)')->required()->rules(['gt:0']),
            Field::money('fee', 'Fee (৳)')->default(0),
            Field::select('payment_channel', 'Payout method', Options::paymentChannels()),
            Field::text('transaction_id', 'Transaction ID'),
            Field::select('status', 'Status', AffiliatePayout::STATUSES)->required()->default('pending'),
            Field::textarea('bank_info', 'Account details'),
            Field::textarea('notes', 'Notes'),
        ];
    }

    public function columns(): array
    {
        return [
            Column::make('affiliate.name', 'Affiliate'),
            Column::make('amount', 'Amount', 'money'),
            Column::make('fee', 'Fee', 'money'),
            Column::make('payment_channel', 'Method'),
            Column::make('transaction_id', 'Transaction ID', 'code'),
            Column::make('status', 'Status', 'badge'),
            Column::make('created_at', 'Requested', 'date'),
        ];
    }

    public function filters(): array
    {
        return ['status' => ['All statuses', AffiliatePayout::STATUSES]];
    }

    /** A paid payout is in the books; only unpaid requests can be removed. */
    public function deletable(\Illuminate\Database\Eloquent\Model $model): bool
    {
        return $model->status !== 'completed';
    }

    public function query(): Builder
    {
        return parent::query()->with('affiliate:id,name');
    }
}
