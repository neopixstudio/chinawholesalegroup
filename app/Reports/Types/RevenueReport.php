<?php

namespace App\Reports\Types;

use App\Models\Order;
use App\Reports\Periods;
use App\Reports\Report;
use App\Reports\ReportContext;
use Illuminate\Support\Collection;

class RevenueReport extends Report
{
    public static string $slug = 'revenue';
    public static string $title = 'Revenue Report';
    public static string $description = 'What was billed, what has been collected and what is still due, by period, payment method and shipping method.';
    public static bool $groupable = true;

    public function build(ReportContext $context): array
    {
        $orders = Order::whereBetween('created_at', $context->range())->whereNotIn('status', Order::VOID)->get()
            ->each(fn ($order) => $order->collected = self::collected($order));

        $billed = (float) $orders->sum('total_price');
        $collected = (float) $orders->sum('collected');

        $byPeriod = Periods::between($context->from, $context->to, $context->group)->map(fn ($label, $key) => $this->row(
            ['period' => $label],
            $orders->filter(fn ($order) => Periods::key($order->created_at, $context->group) === $key),
        ));

        $columns = fn (string $key, string $label) => [
            self::column($key, $label),
            self::column('orders', 'Orders', 'number'),
            self::column('billed', 'Billed', 'money'),
            self::column('collected', 'Collected', 'money'),
            self::column('outstanding', 'Outstanding', 'money'),
            self::column('rate', 'Collected %', 'percent'),
        ];

        $axis = Periods::between($context->from, $context->to, $context->group, short: true);

        return [
            'summary' => [
                self::tile('Billed', $billed, 'money'),
                self::tile('Collected', $collected, 'money'),
                self::tile('Outstanding', $billed - $collected, 'money'),
                self::tile('Collection rate', self::percent($collected, $billed), 'percent'),
                self::tile('Fully paid orders', $orders->where('payment_status', 'paid')->count()),
                self::tile('Unpaid orders', $orders->where('payment_status', 'unpaid')->count()),
            ],
            'chart' => [
                'title' => 'Collected revenue',
                'format' => 'money',
                'points' => $byPeriod->map(fn ($row, $key) => [
                    'label' => $axis[$key], 'value' => $row['collected'], 'note' => 'of ৳' . number_format($row['billed']) . ' billed',
                ])->values(),
            ],
            'tables' => [
                ['title' => 'Revenue by period', 'columns' => $columns('period', 'Period'), 'rows' => $byPeriod->values()],
                [
                    'title' => 'Revenue by payment method',
                    'columns' => $columns('method', 'Payment method'),
                    'rows' => $orders->groupBy(fn ($order) => strtoupper($order->payment_method))
                        ->map(fn ($group, $method) => $this->row(['method' => $method], $group))->sortByDesc('billed')->values(),
                ],
                [
                    'title' => 'Revenue by shipping method',
                    'columns' => $columns('method', 'Shipping method'),
                    'rows' => $orders->groupBy(fn ($order) => $order->shipping_label)
                        ->map(fn ($group, $method) => $this->row(['method' => $method], $group))->sortByDesc('billed')->values(),
                ],
            ],
        ];
    }

    private function row(array $row, Collection $orders): array
    {
        $billed = (float) $orders->sum('total_price');
        $collected = (float) $orders->sum('collected');

        return $row + [
            'orders' => $orders->count(),
            'billed' => $billed,
            'collected' => $collected,
            'outstanding' => $billed - $collected,
            'rate' => self::percent($collected, $billed),
        ];
    }
}
