<?php

namespace App\Reports\Types;

use App\Models\Account;
use App\Reports\Accounting;
use App\Reports\Report;
use App\Reports\ReportContext;

class ProfitLossReport extends Report
{
    public static string $slug = 'profit-loss';
    public static string $title = 'Profit & Loss';
    public static string $description = 'Income, cost of sales and expenses for the period, and the profit left over.';

    public function build(ReportContext $context): array
    {
        $accounts = Accounting::balances($context->from, $context->to);
        $costOfSales = [Account::COGS, Account::WRITE_OFFS];

        $income = $accounts->where('type', 'income');
        $cost = $accounts->where('type', 'expense')->whereIn('code', $costOfSales);
        $expenses = $accounts->where('type', 'expense')->whereNotIn('code', $costOfSales);

        $revenue = round($income->sum('balance'), 2);
        $grossProfit = round($revenue - $cost->sum('balance'), 2);
        $netProfit = round($grossProfit - $expenses->sum('balance'), 2);

        return [
            'summary' => [
                self::tile('Income', $revenue, 'money'),
                self::tile('Cost of sales', round($cost->sum('balance'), 2), 'money'),
                self::tile('Gross profit', $grossProfit, 'money'),
                self::tile('Gross margin', self::percent($grossProfit, $revenue), 'percent'),
                self::tile('Operating expenses', round($expenses->sum('balance'), 2), 'money'),
                self::tile($netProfit >= 0 ? 'Net profit' : 'Net loss', $netProfit, 'money', compareAs: 'net'),
            ],
            'chart' => null,
            'tables' => [
                ['title' => 'Income', 'columns' => Accounting::columns(), 'rows' => Accounting::rows($income)],
                ['title' => 'Cost of sales', 'columns' => Accounting::columns(), 'rows' => Accounting::rows($cost)],
                ['title' => 'Operating expenses', 'columns' => Accounting::columns(), 'rows' => Accounting::rows($expenses)],
            ],
        ];
    }
}
