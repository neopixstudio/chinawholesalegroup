<?php

namespace App\Reports\Types;

use App\Models\Account;
use App\Reports\Accounting;
use App\Reports\Report;
use App\Reports\ReportContext;
use App\Support\Company;
use Illuminate\Support\Collection;

class BalanceSheetReport extends Report
{
    public static string $slug = 'balance-sheet';
    public static string $title = 'Balance Sheet';
    public static string $description = 'What the business owns and owes on the chosen date. Assets always equal liabilities plus equity.';
    public static bool $asOf = true;

    public function build(ReportContext $context): array
    {
        $accounts = Accounting::balances(null, $context->to);

        $assets = $accounts->where('type', 'asset');
        $liabilities = $accounts->where('type', 'liability');

        // The books are not closed each year, so profit of earlier fiscal years is
        // added to the retained earnings account here. That account already has
        // dividends taken off it, and any closing entries posted by hand.
        $yearStart = Company::fiscalYearStart($context->to);
        $currentProfit = self::profit(Accounting::balances($yearStart, $context->to));
        $priorProfit = round(self::profit($accounts) - $currentProfit, 2);
        $retained = $accounts->firstWhere('code', Account::RETAINED_EARNINGS)['balance'] ?? 0;

        $equityRows = Accounting::rows($accounts->where('type', 'equity')->where('code', '!=', Account::RETAINED_EARNINGS))
            ->push(['code' => Account::RETAINED_EARNINGS, 'account' => 'Retained earnings (prior years)', 'amount' => round($retained + $priorProfit, 2)])
            ->push(['code' => '', 'account' => 'Current year profit (from ' . $yearStart->format('j M Y') . ')', 'amount' => $currentProfit]);

        $totalAssets = round($assets->sum('balance'), 2);
        $totalLiabilities = round($liabilities->sum('balance'), 2);
        $totalEquity = round($equityRows->sum('amount'), 2);

        return [
            'summary' => [
                self::tile('Assets', $totalAssets, 'money'),
                self::tile('Liabilities', $totalLiabilities, 'money'),
                self::tile('Equity', $totalEquity, 'money'),
                self::tile('Out of balance by', round($totalAssets - $totalLiabilities - $totalEquity, 2), 'money'),
            ],
            'chart' => null,
            'tables' => [
                ['title' => 'Assets', 'columns' => Accounting::columns(), 'rows' => Accounting::rows($assets)],
                ['title' => 'Liabilities', 'columns' => Accounting::columns(), 'rows' => Accounting::rows($liabilities)],
                ['title' => 'Equity', 'columns' => Accounting::columns(), 'rows' => $equityRows],
            ],
        ];
    }

    private static function profit(Collection $accounts): float
    {
        return round($accounts->where('type', 'income')->sum('balance') - $accounts->where('type', 'expense')->sum('balance'), 2);
    }
}
