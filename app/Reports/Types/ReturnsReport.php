<?php

namespace App\Reports\Types;

use App\Models\Order;
use App\Reports\Report;
use App\Reports\ReportContext;

class ReturnsReport extends Report
{
    public static string $slug = 'returns';
    public static string $title = 'Returns Report';
    public static string $description = 'Return requests on orders placed in the period, and how they were resolved.';

    public const STATUSES = ['requested' => 'Requested', 'approved' => 'Approved', 'rejected' => 'Rejected', 'refunded' => 'Refunded'];

    public function filters(): array
    {
        return ['return_status' => ['All return statuses', self::STATUSES]];
    }

    public function build(ReportContext $context): array
    {
        $orders = Order::whereBetween('created_at', $context->range())->get();
        $returns = $orders->whereIn('return_status', array_keys(self::STATUSES))
            ->when($context->filter('return_status'), fn ($rows, $status) => $rows->where('return_status', $status))
            ->sortByDesc('updated_at');

        return [
            'summary' => [
                self::tile('Return requests', $returns->count()),
                self::tile('Return rate', self::percent($returns->count(), $orders->count()), 'percent'),
                self::tile('Awaiting decision', $returns->where('return_status', 'requested')->count()),
                self::tile('Refunded', $returns->where('return_status', 'refunded')->count()),
                self::tile('Refunded value', (float) $returns->where('return_status', 'refunded')->sum('total_price'), 'money'),
            ],
            'chart' => null,
            'tables' => [
                [
                    'title' => 'Returns by status',
                    'columns' => [
                        self::column('status', 'Status', 'badge'),
                        self::column('orders', 'Orders', 'number'),
                        self::column('value', 'Order value', 'money'),
                    ],
                    'rows' => collect(self::STATUSES)->map(fn ($label, $status) => [
                        'status' => $status,
                        'orders' => $returns->where('return_status', $status)->count(),
                        'value' => (float) $returns->where('return_status', $status)->sum('total_price'),
                    ])->values(),
                ],
                [
                    'title' => 'Return requests',
                    'columns' => [
                        self::column('order', 'Order'),
                        self::column('date', 'Ordered', 'date'),
                        self::column('customer', 'Customer'),
                        self::column('value', 'Order value', 'money'),
                        self::column('status', 'Return status', 'badge'),
                        self::column('reason', 'Reason'),
                        self::column('notes', 'Notes'),
                    ],
                    'rows' => $returns->map(fn ($order) => [
                        'order' => $order->order_number,
                        'date' => $order->created_at->format('Y-m-d'),
                        'customer' => $order->customer_name,
                        'value' => (float) $order->total_price,
                        'status' => $order->return_status,
                        'reason' => $order->return_reason,
                        'notes' => $order->return_notes,
                    ])->values(),
                ],
            ],
        ];
    }
}
