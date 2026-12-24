<?php

namespace App\Reports\Types;

use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Reports\Report;
use App\Reports\ReportContext;
use Illuminate\Support\Collection;

class PaymentsReport extends Report
{
    public static string $slug = 'payments';
    public static string $title = 'Payments Report';
    public static string $description = 'Transactions recorded under Payments → Transactions, by method and status.';

    public function build(ReportContext $context): array
    {
        $payments = Payment::whereBetween('paid_at', $context->range())->get();
        $completed = $payments->where('status', 'completed');
        $received = (float) $completed->where('type', 'payment')->sum('amount');
        $refunded = (float) $completed->where('type', 'refund')->sum('amount');
        $methods = PaymentMethod::pluck('name', 'code');

        return [
            'summary' => [
                self::tile('Received', $received, 'money'),
                self::tile('Refunded', $refunded, 'money'),
                self::tile('Net', $received - $refunded, 'money'),
                self::tile('Pending', (float) $payments->where('status', 'pending')->sum('amount'), 'money'),
                self::tile('Failed transactions', $payments->where('status', 'failed')->count()),
            ],
            'chart' => null,
            'tables' => [
                [
                    'title' => 'By payment method',
                    'columns' => [
                        self::column('method', 'Method'),
                        self::column('transactions', 'Transactions', 'number'),
                        self::column('received', 'Received', 'money'),
                        self::column('refunded', 'Refunded', 'money'),
                        self::column('net', 'Net', 'money'),
                        self::column('pending', 'Pending', 'money'),
                    ],
                    'rows' => $payments->groupBy('payment_channel')
                        ->map(fn (Collection $group, $code) => ['method' => $methods[$code] ?? $code] + $this->totals($group))
                        ->sortByDesc('net')->values(),
                ],
                [
                    'title' => 'By status',
                    'columns' => [
                        self::column('status', 'Status', 'badge'),
                        self::column('transactions', 'Transactions', 'number'),
                        self::column('amount', 'Amount', 'money'),
                    ],
                    'rows' => $payments->groupBy('status')->map(fn ($group, $status) => [
                        'status' => $status, 'transactions' => $group->count(), 'amount' => (float) $group->sum('amount'),
                    ])->values(),
                ],
            ],
        ];
    }

    private function totals(Collection $payments): array
    {
        $completed = $payments->where('status', 'completed');
        $received = (float) $completed->where('type', 'payment')->sum('amount');
        $refunded = (float) $completed->where('type', 'refund')->sum('amount');

        return [
            'transactions' => $payments->count(),
            'received' => $received,
            'refunded' => $refunded,
            'net' => $received - $refunded,
            'pending' => (float) $payments->where('status', 'pending')->sum('amount'),
        ];
    }
}
