<?php

namespace App\Reports\Types;

use App\Models\Account;
use App\Models\CustomsDeclaration;
use App\Models\JournalLine;
use App\Models\Order;
use App\Models\TaxPayment;
use App\Reports\Report;
use App\Reports\ReportContext;

class VatReturnReport extends Report
{
    public static string $slug = 'vat-return';
    public static string $title = 'VAT Return (Mushak-9.1)';
    public static string $description = 'Output VAT on sales less input VAT credit from imports for the period — the figures for the monthly Mushak-9.1 return.';

    public function build(ReportContext $context): array
    {
        $net = fn (string $code, string $source) => (float) JournalLine::query()
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->where('journal_lines.account_id', Account::idFor($code))
            ->where('journal_entries.source', $source)
            ->whereDate('journal_entries.date', '>=', $context->from->toDateString())
            ->whereDate('journal_entries.date', '<=', $context->to->toDateString())
            ->selectRaw('SUM(credit) - SUM(debit) as net')->value('net');

        $output = round($net(Account::VAT_PAYABLE, 'sale'), 2);
        $input = round(-$net(Account::INPUT_VAT, 'customs'), 2);
        $paid = (float) TaxPayment::where('type', 'vat')->whereBetween('date', [$context->from->toDateString(), $context->to->toDateString()])->sum('amount');

        $orders = Order::where('tax_total', '>', 0)->whereNotIn('status', Order::VOID)->whereBetween('created_at', $context->range())->latest()->get();
        $imports = CustomsDeclaration::whereBetween('date', [$context->from->toDateString(), $context->to->toDateString()])->latest('date')->get();

        return [
            'summary' => [
                self::tile('Output VAT (sales)', $output, 'money'),
                self::tile('Input VAT credit (imports)', $input, 'money'),
                self::tile($output >= $input ? 'Net VAT payable' : 'Credit carried forward', abs(round($output - $input, 2)), 'money'),
                self::tile('VAT paid in period', $paid, 'money'),
            ],
            'chart' => null,
            'tables' => [
                [
                    'title' => 'Sales with VAT',
                    'columns' => [self::column('order', 'Order'), self::column('date', 'Date', 'date'), self::column('value', 'Sale value', 'money'), self::column('vat', 'VAT', 'money')],
                    'rows' => $orders->map(fn ($o) => ['order' => $o->order_number, 'date' => $o->created_at->format('Y-m-d'), 'value' => (float) $o->total_price, 'vat' => (float) $o->tax_total]),
                ],
                [
                    'title' => 'Imports (input credit)',
                    'columns' => [self::column('be', 'Bill of Entry'), self::column('date', 'Date', 'date'), self::column('value', 'Assessable value', 'money'), self::column('vat', 'Import VAT', 'money'), self::column('at', 'AT', 'money')],
                    'rows' => $imports->map(fn ($d) => ['be' => $d->be_number, 'date' => $d->date->format('Y-m-d'), 'value' => (float) $d->assessable_value, 'vat' => (float) $d->vat, 'at' => (float) $d->advance_tax]),
                ],
            ],
        ];
    }
}
