<?php

namespace App\Reports\Types;

use App\Models\Order;
use App\Reports\Report;
use App\Reports\ReportContext;

class OrdersReport extends Report
{
    public static string $slug = 'orders';
    public static string $title = 'Orders Report';
    public static string $description = 'Every order placed in the period, with its payment and fulfilment status.';

    private const NO_COURIER = '(none)';

    public function filters(): array
    {
        return [
            'status' => ['All statuses', Order::STATUSES],
            'payment_status' => ['All payments', ['paid' => 'Paid', 'partially_paid' => 'Partially paid', 'unpaid' => 'Unpaid']],
            'shipping_method' => ['All shipping', Order::SHIPPING],
            'courier' => ['All couriers', [self::NO_COURIER => 'No courier yet'] + Order::couriers()],
        ];
    }

    public function build(ReportContext $context): array
    {
        $orders = Order::whereBetween('created_at', $context->range())
            ->when($context->filter('status'), fn ($q, $v) => $q->where('status', $v))
            ->when($context->filter('payment_status'), fn ($q, $v) => $q->where('payment_status', $v))
            ->when($context->filter('shipping_method'), fn ($q, $v) => $q->where('shipping_method', $v))
            ->when($context->filter('courier'), fn ($q, $v) => $v === self::NO_COURIER
                ? $q->whereRaw("TRIM(COALESCE(courier_name, '')) = ''")
                : $q->whereRaw('LOWER(TRIM(courier_name)) = ?', [$v]))
            ->withSum('items as items_count', 'quantity')
            ->latest()
            ->get();

        $rows = $orders->map(function ($order) {
            $paid = self::collected($order);

            return [
                'order' => $order->order_number,
                'date' => $order->created_at->format('Y-m-d H:i'),
                'customer' => $order->customer_name,
                'phone' => $order->customer_phone,
                'items' => (int) $order->items_count,
                'total' => (float) $order->total_price,
                'paid' => $paid,
                'due' => (float) $order->total_price - $paid,
                'status' => $order->status,
                'payment' => $order->payment_status,
                'shipping' => $order->shipping_label,
                'courier' => $order->courier_name,
            ];
        });

        $byStatus = collect(Order::STATUSES)->map(fn ($label, $status) => [
            'status' => $status,
            'orders' => $orders->where('status', $status)->count(),
            'value' => (float) $orders->where('status', $status)->sum('total_price'),
            'share' => self::percent($orders->where('status', $status)->count(), $orders->count()),
        ])->values();

        $open = $orders->whereIn('status', Order::OPEN);

        return [
            'summary' => [
                self::tile('Orders', $orders->count()),
                self::tile('Order value', (float) $orders->sum('total_price'), 'money'),
                self::tile('Open orders', $open->count()),
                self::tile('Delivered', $orders->where('status', 'delivered')->count()),
                self::tile('Cancelled', $orders->where('status', 'cancelled')->count()),
                self::tile('Cancellation rate', self::percent($orders->where('status', 'cancelled')->count(), $orders->count()), 'percent'),
            ],
            'chart' => null,
            'tables' => [
                [
                    'title' => 'Orders by status',
                    'columns' => [
                        self::column('status', 'Status', 'badge'),
                        self::column('orders', 'Orders', 'number'),
                        self::column('share', 'Share', 'percent'),
                        self::column('value', 'Value', 'money'),
                    ],
                    'rows' => $byStatus,
                ],
                [
                    'title' => 'Orders',
                    'columns' => [
                        self::column('order', 'Order'),
                        self::column('date', 'Date', 'date'),
                        self::column('customer', 'Customer'),
                        self::column('phone', 'Phone'),
                        self::column('items', 'Items', 'number'),
                        self::column('total', 'Total', 'money'),
                        self::column('paid', 'Paid', 'money'),
                        self::column('due', 'Due', 'money'),
                        self::column('status', 'Status', 'badge'),
                        self::column('payment', 'Payment', 'badge'),
                        self::column('shipping', 'Shipping'),
                        self::column('courier', 'Courier'),
                    ],
                    'rows' => $rows,
                ],
            ],
        ];
    }
}
