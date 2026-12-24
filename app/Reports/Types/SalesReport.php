<?php

namespace App\Reports\Types;

use App\Models\Order;
use App\Reports\Periods;
use App\Reports\Report;
use App\Reports\ReportContext;

class SalesReport extends Report
{
    public static string $slug = 'sales';
    public static string $title = 'Sales Report';
    public static string $description = 'Orders, items sold and gross sales over time. Cancelled and returned (RTO) orders are excluded from sales.';
    public static bool $groupable = true;

    public function build(ReportContext $context): array
    {
        $orders = Order::whereBetween('created_at', $context->range())->withSum('items as items_sold', 'quantity')->get();
        $sales = $orders->whereNotIn('status', Order::VOID);
        $cancelled = $orders->whereIn('status', Order::VOID);
        $gross = (float) $sales->sum('total_price');

        $rows = Periods::between($context->from, $context->to, $context->group)->map(fn ($label) => [
            'period' => $label, 'orders' => 0, 'items' => 0, 'cancelled' => 0, 'gross' => 0.0, 'average' => 0.0,
        ]);
        foreach ($orders as $order) {
            $key = Periods::key($order->created_at, $context->group);
            if (! $rows->has($key)) {
                continue;
            }
            $row = $rows[$key];
            if ($order->isVoid()) {
                $row['cancelled']++;
            } else {
                $row['orders']++;
                $row['items'] += (int) $order->items_sold;
                $row['gross'] += (float) $order->total_price;
            }
            $row['average'] = $row['orders'] ? $row['gross'] / $row['orders'] : 0;
            $rows[$key] = $row;
        }

        $axis = Periods::between($context->from, $context->to, $context->group, short: true);

        return [
            'summary' => [
                self::tile('Gross sales', $gross, 'money'),
                self::tile('Orders', $sales->count()),
                self::tile('Items sold', (int) $sales->sum('items_sold')),
                self::tile('Average order', $sales->count() ? $gross / $sales->count() : 0, 'money'),
                self::tile('Buying customers', $sales->pluck('user_id')->unique()->count()),
                self::tile('Cancelled or RTO', $cancelled->count()),
            ],
            'chart' => [
                'title' => 'Gross sales',
                'format' => 'money',
                'points' => $rows->map(fn ($row, $key) => [
                    'label' => $axis[$key], 'value' => $row['gross'], 'note' => $row['orders'] . ' ' . str('order')->plural($row['orders']),
                ])->values(),
            ],
            'tables' => [[
                'title' => 'Sales by period',
                'columns' => [
                    self::column('period', 'Period'),
                    self::column('orders', 'Orders', 'number'),
                    self::column('items', 'Items sold', 'number'),
                    self::column('cancelled', 'Cancelled or RTO', 'number'),
                    self::column('average', 'Average order', 'money'),
                    self::column('gross', 'Gross sales', 'money'),
                ],
                'rows' => $rows->values(),
            ]],
        ];
    }
}
