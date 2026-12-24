<?php

namespace App\Reports\Types;

use App\Models\Account;
use App\Reports\Accounting;
use App\Reports\Report;
use App\Reports\ReportContext;

class TrialBalanceReport extends Report
{
    public static string $slug = 'trial-balance';
    public static string $title = 'Trial Balance';
    public static string $description = 'Every account’s balance on the chosen date. Total debits always equal total credits.';
    public static bool $asOf = true;

    public function build(ReportContext $context): array
    {
        $accounts = Accounting::balances(null, $context->to)->filter(fn ($a) => $a['debit'] > 0 || $a['credit'] > 0);

        $rows = $accounts->map(function ($a) {
            $net = round($a['debit'] - $a['credit'], 2);

            return [
                'code' => $a['code'],
                'account' => $a['name'],
                'type' => Account::TYPES[$a['type']],
                'debit' => $net > 0 ? $net : 0,
                'credit' => $net < 0 ? -$net : 0,
            ];
        })->values();

        $debits = round($rows->sum('debit'), 2);
        $credits = round($rows->sum('credit'), 2);

        return [
            'summary' => [
                self::tile('Total debits', $debits, 'money'),
                self::tile('Total credits', $credits, 'money'),
                self::tile('Difference', round($debits - $credits, 2), 'money'),
                self::tile('As of', $context->to->format('d M Y'), 'text'),
            ],
            'chart' => null,
            'tables' => [[
                'title' => 'Balances as of ' . $context->to->format('d M Y'),
                'columns' => [
                    self::column('code', 'Code'),
                    self::column('account', 'Account'),
                    self::column('type', 'Type'),
                    self::column('debit', 'Debit', 'money'),
                    self::column('credit', 'Credit', 'money'),
                ],
                'rows' => $rows,
            ]],
        ];
    }
}
