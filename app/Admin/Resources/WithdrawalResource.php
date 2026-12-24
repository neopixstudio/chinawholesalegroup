<?php

namespace App\Admin\Resources;

use App\Admin\Column;
use App\Admin\Field;
use App\Admin\Resource;
use App\Admin\Resources\Concerns\HandlesPayoutRequests;
use App\Models\SellerWithdrawal;
use Illuminate\Database\Eloquent\Builder;

class WithdrawalResource extends Resource
{
    use HandlesPayoutRequests;

    public static string $uri = 'marketplace/withdrawals';
    public static string $model = SellerWithdrawal::class;
    public static string $title = 'Withdrawals';
    public static string $singular = 'Withdrawal';
    public static string $subtitle = 'Payouts of vendor earnings';
    public static array $search = ['transaction_id', 'payment_channel'];

    public const STATUSES = ['pending' => 'Pending', 'processing' => 'Processing', 'completed' => 'Completed', 'rejected' => 'Rejected'];

    public function fields(): array
    {
        return [
            Field::belongsTo('seller_id', 'Vendor', Options::sellers())->required()->wide(),
            Field::money('amount', 'Amount (৳)')->required()->rules(['gt:0']),
            Field::money('fee', 'Fee (৳)')->default(0),
            Field::select('payment_channel', 'Payout method', Options::paymentChannels()),
            Field::text('transaction_id', 'Transaction ID'),
            Field::select('status', 'Status', self::STATUSES)->required()->default('pending'),
            Field::textarea('bank_info', 'Account details'),
            Field::textarea('notes', 'Notes'),
        ];
    }

    public function columns(): array
    {
        return [
            Column::make('seller.store_name', 'Vendor'),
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
        return ['status' => ['All statuses', self::STATUSES]];
    }

    public function query(): Builder
    {
        return parent::query()->with('seller:id,store_name');
    }
}
