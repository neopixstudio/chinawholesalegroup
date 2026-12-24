<?php

namespace App\Reports\Types;

use App\Models\Dividend;
use App\Models\Shareholder;
use App\Reports\Report;
use App\Reports\ReportContext;
use App\Support\Company;

class CapTableReport extends Report
{
    public static string $slug = 'cap-table';
    public static string $title = 'Cap Table';
    public static string $description = 'Who owns the company on the chosen date: shares, ownership, money invested, loans outstanding and dividends received.';
    public static bool $asOf = true;

    public function build(ReportContext $context): array
    {
        $asOf = $context->to;
        $dividends = Dividend::where('status', 'paid')->whereDate('paid_at', '<=', $asOf)->get();

        $rows = Shareholder::with(['investments' => fn ($q) => $q->whereDate('date', '<=', $asOf), 'shareTransactions' => fn ($q) => $q->whereDate('date', '<=', $asOf)])
            ->get()->map(function ($holder) use ($asOf, $dividends) {
                $sum = fn ($type) => $holder->investments->where('type', $type)->sum(fn ($i) => $i->baseAmount());

                return [
                    'name' => $holder->name,
                    'role' => $holder->is_director ? ($holder->designation ?: 'Director') : 'Shareholder',
                    'shares' => $holder->sharesHeld($asOf),
                    'paid_for_shares' => round($holder->shareTransactions->where('type', 'issue')->sum(fn ($t) => $t->shares * (float) $t->price_per_share), 2),
                    'capital' => round($sum('capital') - $sum('withdrawal'), 2),
                    'loans' => round($sum('loan_in') - $sum('loan_repayment'), 2),
                    'dividends' => round($dividends->sum(fn ($d) => collect($d->allocations)->firstWhere('shareholder_id', $holder->id)['net'] ?? 0), 2),
                ];
            })->filter(fn ($r) => $r['shares'] > 0 || $r['capital'] || $r['loans'])->values();

        $total = max(1, $rows->sum('shares'));
        $rows = $rows->map(fn ($r) => $r + ['ownership' => round($r['shares'] / $total * 100, 2)])->sortByDesc('shares')->values();
        $face = Company::faceValue();

        return [
            'summary' => [
                self::tile('Shares issued', $rows->sum('shares')),
                self::tile('Paid-up capital', round($rows->sum('shares') * $face, 2), 'money'),
                self::tile('Shareholders', $rows->where('shares', '>', 0)->count()),
                self::tile('Investor loans', round($rows->sum('loans'), 2), 'money'),
                self::tile('Dividends paid', round($rows->sum('dividends'), 2), 'money'),
            ],
            'chart' => [
                'title' => 'Shares held',
                'format' => 'number',
                'points' => $rows->where('shares', '>', 0)->map(fn ($r) => ['label' => str($r['name'])->limit(14)->toString(), 'value' => $r['shares'], 'note' => $r['ownership'] . '%'])->values(),
            ],
            'tables' => [[
                'title' => 'Shareholders as of ' . $asOf->format('d M Y'),
                'columns' => [
                    self::column('name', 'Shareholder'),
                    self::column('role', 'Role'),
                    self::column('shares', 'Shares', 'number'),
                    self::column('ownership', 'Ownership', 'percent'),
                    self::column('paid_for_shares', 'Paid for shares', 'money'),
                    self::column('capital', 'Other capital', 'money'),
                    self::column('loans', 'Loans outstanding', 'money'),
                    self::column('dividends', 'Dividends received', 'money'),
                ],
                'rows' => $rows,
            ]],
        ];
    }
}
