<?php

namespace App\Reports\Types;

use App\Models\Account;
use App\Models\TaxPayment;
use App\Models\TaxRebate;
use App\Reports\Accounting;
use App\Reports\Report;
use App\Reports\ReportContext;
use App\Support\Company;

class TaxSummaryReport extends Report
{
    public static string $slug = 'tax-summary';
    public static string $title = 'Tax Summary';
    public static string $description = 'Every government tax position in one place: VAT, advance income tax, an estimate of corporate income tax, withholding and rebates.';

    public function build(ReportContext $context): array
    {
        $period = Accounting::balances($context->from, $context->to)->keyBy('code');
        $toDate = Accounting::balances(null, $context->to)->keyBy('code');

        // Profit before income tax for the period, from the books.
        $income = $period->where('type', 'income')->sum('balance');
        $expenses = $period->where('type', 'expense')->where('code', '!=', Account::INCOME_TAX)->sum('balance');
        $profit = round($income - $expenses, 2);
        $rate = (float) Company::get('tax_corporate_rate');
        $estimate = round(max($profit, 0) * $rate / 100, 2);
        $ait = round($toDate[Account::ADVANCE_INCOME_TAX]['balance'] ?? 0, 2);

        $payments = TaxPayment::whereBetween('date', [$context->from->toDateString(), $context->to->toDateString()])->get();
        $rebates = TaxRebate::whereBetween('claimed_at', [$context->from->toDateString(), $context->to->toDateString()])->get();

        return [
            'summary' => [
                self::tile('VAT payable now', round($toDate[Account::VAT_PAYABLE]['balance'] ?? 0, 2), 'money'),
                self::tile('Input VAT credit', round($toDate[Account::INPUT_VAT]['balance'] ?? 0, 2), 'money'),
                self::tile('Profit before tax', $profit, 'money'),
                self::tile("Income tax estimate ({$rate}%)", $estimate, 'money'),
                self::tile('AIT paid at import', $ait, 'money'),
                self::tile('Withholding to deposit', round($toDate[Account::WITHHOLDING_PAYABLE]['balance'] ?? 0, 2), 'money'),
            ],
            'chart' => null,
            'tables' => [
                [
                    'title' => 'Income tax position',
                    'columns' => [self::column('item', 'Item'), self::column('amount', 'Amount', 'money')],
                    'rows' => [
                        ['item' => 'Profit before tax for the period', 'amount' => $profit],
                        ['item' => "Estimated corporate tax at {$rate}%", 'amount' => $estimate],
                        ['item' => 'Less: advance income tax paid at import', 'amount' => -$ait],
                        ['item' => 'Estimated income tax still due', 'amount' => round(max($estimate - $ait, 0), 2)],
                    ],
                ],
                [
                    'title' => 'Tax payments',
                    'columns' => [self::column('date', 'Date', 'date'), self::column('type', 'Tax'), self::column('period', 'Period'), self::column('amount', 'Cash', 'money'), self::column('credit', 'Credit used', 'money')],
                    'rows' => $payments->map(fn ($p) => ['date' => $p->date->format('Y-m-d'), 'type' => \App\Admin\Resources\TaxPaymentResource::TYPES[$p->type], 'period' => $p->period, 'amount' => (float) $p->amount, 'credit' => (float) $p->credit_used]),
                ],
                [
                    'title' => 'Rebates & incentives',
                    'columns' => [self::column('date', 'Claimed', 'date'), self::column('type', 'Type'), self::column('status', 'Status', 'badge'), self::column('amount', 'Amount', 'money')],
                    'rows' => $rebates->map(fn ($r) => ['date' => $r->claimed_at->format('Y-m-d'), 'type' => \App\Admin\Resources\TaxRebateResource::TYPES[$r->type], 'status' => $r->status, 'amount' => (float) $r->amount]),
                ],
            ],
        ];
    }
}
