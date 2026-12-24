<?php

namespace App\Reports\Types;

use App\Models\Account;
use App\Models\JournalLine;
use App\Reports\Report;
use App\Reports\ReportContext;

class GeneralLedgerReport extends Report
{
    public static string $slug = 'general-ledger';
    public static string $title = 'General Ledger';
    public static string $description = 'Every posting to one account in the period, with its running balance.';

    public function filters(): array
    {
        return ['account' => ['Choose an account', Account::orderBy('code')->get()->mapWithKeys(fn ($a) => [$a->id => $a->label()])->all()]];
    }

    public function build(ReportContext $context): array
    {
        $account = Account::find($context->filter('account')) ?? Account::where('code', Account::CASH)->first() ?? Account::orderBy('code')->first();
        $sign = $account->isDebitNormal() ? 1 : -1;

        $lines = fn () => JournalLine::query()
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->where('journal_lines.account_id', $account->id);

        $before = $lines()->whereDate('journal_entries.date', '<', $context->from->toDateString())
            ->selectRaw('SUM(debit) as debit, SUM(credit) as credit')->first();
        $opening = round($sign * ((float) $before->debit - (float) $before->credit), 2);

        $balance = $opening;
        $rows = $lines()
            ->whereDate('journal_entries.date', '>=', $context->from->toDateString())
            ->whereDate('journal_entries.date', '<=', $context->to->toDateString())
            ->orderBy('journal_entries.date')->orderBy('journal_entries.id')
            ->get(['journal_entries.date', 'journal_entries.number', 'journal_entries.description', 'journal_lines.memo', 'journal_lines.debit', 'journal_lines.credit'])
            ->map(function ($line) use (&$balance, $sign) {
                $balance = round($balance + $sign * ((float) $line->debit - (float) $line->credit), 2);

                return [
                    'date' => \Illuminate\Support\Carbon::parse($line->date)->format('Y-m-d'),
                    'entry' => $line->number,
                    'description' => $line->memo ? "{$line->description} — {$line->memo}" : $line->description,
                    'debit' => (float) $line->debit,
                    'credit' => (float) $line->credit,
                    'balance' => $balance,
                ];
            });

        return [
            'summary' => [
                self::tile('Account', $account->label(), 'text'),
                self::tile('Opening balance', $opening, 'money'),
                self::tile('Debits', round($rows->sum('debit'), 2), 'money'),
                self::tile('Credits', round($rows->sum('credit'), 2), 'money'),
                self::tile('Closing balance', $balance, 'money'),
            ],
            'chart' => null,
            'tables' => [[
                'title' => $account->label(),
                'columns' => [
                    self::column('date', 'Date', 'date'),
                    self::column('entry', 'Entry'),
                    self::column('description', 'Description'),
                    self::column('debit', 'Debit', 'money'),
                    self::column('credit', 'Credit', 'money'),
                    self::column('balance', 'Balance', 'money'),
                ],
                'rows' => $rows,
            ]],
        ];
    }
}
