<?php

namespace App\Reports\Types;

use App\Models\Order;
use App\Models\User;
use App\Reports\Periods;
use App\Reports\Report;
use App\Reports\ReportContext;

class CustomersReport extends Report
{
    public static string $slug = 'customers';
    public static string $title = 'Customer Report';
    public static string $description = 'New sign-ups, repeat buyers and what each customer spent in the period. RTO counts parcels that came back undelivered; the RTO rate is their share of the parcels that were delivered or came back.';
    public static bool $groupable = true;

    public function filters(): array
    {
        return ['rto' => ['All customers', ['yes' => 'Customers with RTO orders']]];
    }

    public function build(ReportContext $context): array
    {
        $orders = Order::whereBetween('created_at', $context->range())->where('status', '!=', 'cancelled')
            ->get(['id', 'status', 'user_id', 'customer_name', 'customer_email', 'customer_phone', 'total_price', 'created_at']);
        $signups = User::whereBetween('created_at', $context->range())->get(['id', 'created_at']);
        $users = User::whereIn('id', $orders->pluck('user_id')->unique())->get(['id', 'name', 'email', 'created_at'])->keyBy('id');

        $rows = $orders->groupBy(fn ($order) => $order->user_id ?? $order->customer_email)->map(function ($group) use ($users) {
            $user = $users[$group->first()->user_id] ?? null; // gone when the account was deleted
            // Returned parcels are not sales, but a customer with nothing else still has to be listed.
            $rto = $group->where('status', 'rto')->count();
            $bought = $group->where('status', '!=', 'rto');
            $spent = (float) $bought->sum('total_price');

            return [
                'customer' => $user?->name ?? $group->first()->customer_name,
                'email' => $user?->email ?? $group->first()->customer_email,
                'phone' => $group->first()->customer_phone,
                'orders' => $bought->count(),
                'rto' => $rto,
                'rto_rate' => self::percent($rto, $rto + $group->where('status', 'delivered')->count()),
                'spent' => $spent,
                'average' => $bought->isEmpty() ? null : $spent / $bought->count(),
                'last_order' => $group->max('created_at')->format('Y-m-d'),
                'joined' => $user?->created_at?->format('Y-m-d'),
            ];
        })->sortBy([['spent', 'desc'], ['rto', 'desc']])->values();
        $buyers = $rows->where('orders', '>', 0);

        $signupsByPeriod = Periods::between($context->from, $context->to, $context->group, short: true)->map(fn ($label, $key) => [
            'label' => $label,
            'value' => $signups->filter(fn ($user) => Periods::key($user->created_at, $context->group) === $key)->count(),
            'note' => 'new customers',
        ]);

        return [
            'summary' => [
                self::tile('New customers', $signups->count()),
                self::tile('Buying customers', $buyers->count()),
                self::tile('Repeat customers', $buyers->where('orders', '>', 1)->count()),
                self::tile('Repeat rate', self::percent($buyers->where('orders', '>', 1)->count(), $buyers->count()), 'percent'),
                self::tile('Spend per customer', $buyers->count() ? $buyers->sum('spent') / $buyers->count() : 0, 'money'),
                self::tile('RTO orders', $rows->sum('rto')),
            ],
            'chart' => ['title' => 'New customer sign-ups', 'format' => 'number', 'points' => $signupsByPeriod->values()],
            'tables' => [[
                'title' => 'Customers who ordered',
                'columns' => [
                    self::column('customer', 'Customer'),
                    self::column('email', 'Email'),
                    self::column('phone', 'Phone'),
                    self::column('orders', 'Orders', 'number'),
                    self::column('rto', 'RTO', 'number'),
                    self::column('rto_rate', 'RTO rate', 'percent'),
                    self::column('spent', 'Total spent', 'money'),
                    self::column('average', 'Average order', 'money'),
                    self::column('last_order', 'Last order', 'date'),
                    self::column('joined', 'Joined', 'date'),
                ],
                'rows' => $context->filter('rto') ? $rows->where('rto', '>', 0)->values() : $rows,
            ]],
        ];
    }
}
