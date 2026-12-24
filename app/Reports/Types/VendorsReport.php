<?php

namespace App\Reports\Types;

use App\Models\Seller;
use App\Models\SellerEarning;
use App\Models\SellerWithdrawal;
use App\Reports\Report;
use App\Reports\ReportContext;

class VendorsReport extends Report
{
    public static string $slug = 'vendors';
    public static string $title = 'Vendor Report';
    public static string $description = 'Vendor sales in the period, the marketplace commission on them, plus all-time payouts and the balance still owed to each vendor. Counts orders placed since seller earnings were introduced.';

    public function build(ReportContext $context): array
    {
        $sales = $this->sales($context->range());
        // Balances are all-time: what a vendor has earned overall minus what was paid or is being paid out.
        $lifetime = $this->sales(null);

        $withdrawals = SellerWithdrawal::query()
            ->selectRaw("seller_id, SUM(CASE WHEN status = 'completed' THEN amount ELSE 0 END) as paid, SUM(CASE WHEN status IN ('pending', 'processing') THEN amount ELSE 0 END) as pending")
            ->groupBy('seller_id')
            ->get()
            ->keyBy('seller_id');

        $rows = Seller::withCount('products')->orderBy('store_name')->get()->map(function ($seller) use ($sales, $lifetime, $withdrawals) {
            $paid = (float) ($withdrawals[$seller->id]->paid ?? 0);
            $pending = (float) ($withdrawals[$seller->id]->pending ?? 0);

            return [
                'store' => $seller->store_name,
                'owner' => $seller->name,
                'verified' => $seller->verified_at ? 'Yes' : 'No',
                'products' => $seller->products_count,
                'orders' => (int) ($sales[$seller->id]->orders ?? 0),
                'units' => (int) ($sales[$seller->id]->units ?? 0),
                'sales' => (float) ($sales[$seller->id]->revenue ?? 0),
                'commission' => (float) ($sales[$seller->id]->commission ?? 0),
                'paid' => $paid,
                'pending' => $pending,
                'balance' => round((float) ($lifetime[$seller->id]->net ?? 0) - $paid - $pending, 2),
            ];
        })->sortByDesc('sales')->values();

        return [
            'summary' => [
                self::tile('Vendor sales', (float) $rows->sum('sales'), 'money'),
                self::tile('Platform commission', (float) $rows->sum('commission'), 'money'),
                self::tile('Vendors with sales', $rows->where('sales', '>', 0)->count()),
                self::tile('Paid out (all time)', (float) $rows->sum('paid'), 'money', compareAs: false),
                self::tile('Pending payouts', (float) $rows->sum('pending'), 'money', compareAs: false),
                self::tile('Owed to vendors', (float) $rows->sum('balance'), 'money', compareAs: false),
            ],
            'chart' => [
                'title' => 'Sales by vendor',
                'format' => 'money',
                'points' => $rows->where('sales', '>', 0)->take(12)->map(fn ($row) => [
                    'label' => str($row['store'])->limit(14)->toString(), 'value' => $row['sales'], 'note' => $row['store'] . ' · ' . $row['orders'] . ' orders',
                ])->values(),
            ],
            'tables' => [[
                'title' => 'Vendors',
                'columns' => [
                    self::column('store', 'Store'),
                    self::column('owner', 'Owner'),
                    self::column('verified', 'Verified'),
                    self::column('products', 'Products', 'number'),
                    self::column('orders', 'Orders', 'number'),
                    self::column('units', 'Units sold', 'number'),
                    self::column('sales', 'Sales', 'money'),
                    self::column('commission', 'Commission', 'money'),
                    self::column('paid', 'Paid out', 'money'),
                    self::column('pending', 'Pending payout', 'money'),
                    self::column('balance', 'Balance owed', 'money'),
                ],
                'rows' => $rows,
            ]],
        ];
    }

    /**
     * Sales per vendor, from the earnings each sold line created. A cancelled or
     * returned sale no longer counts.
     */
    private function sales(?array $range)
    {
        return SellerEarning::query()
            ->join('orders', 'orders.id', '=', 'seller_earnings.order_id')
            ->join('order_items', 'order_items.id', '=', 'seller_earnings.order_item_id')
            ->where('seller_earnings.status', '!=', 'cancelled')
            ->when($range, fn ($q) => $q->whereBetween('orders.created_at', $range))
            ->selectRaw('seller_earnings.seller_id, SUM(order_items.quantity) as units, SUM(seller_earnings.gross) as revenue, SUM(seller_earnings.commission) as commission, SUM(seller_earnings.net) as net, COUNT(DISTINCT seller_earnings.order_id) as orders')
            ->groupBy('seller_earnings.seller_id')
            ->get()
            ->keyBy('seller_id');
    }
}
