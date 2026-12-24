<?php

namespace App\Reports;

use App\Models\Account;
use App\Models\JournalLine;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/** Account balances from the journal, for the accounting reports. */
class Accounting
{
    /**
     * Each account with its debit and credit totals for entries dated within
     * the range, and its balance on its normal side (positive = normal).
     */
    public static function balances(?CarbonInterface $from, CarbonInterface $to): Collection
    {
        $totals = JournalLine::query()
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->when($from, fn ($q) => $q->whereDate('journal_entries.date', '>=', $from->toDateString()))
            ->whereDate('journal_entries.date', '<=', $to->toDateString())
            ->selectRaw('account_id, SUM(debit) as debit, SUM(credit) as credit')
            ->groupBy('account_id')
            ->get()
            ->keyBy('account_id');

        return Account::orderBy('code')->get()->map(function ($account) use ($totals) {
            $debit = (float) ($totals[$account->id]->debit ?? 0);
            $credit = (float) ($totals[$account->id]->credit ?? 0);

            return [
                'id' => $account->id,
                'code' => $account->code,
                'name' => $account->name,
                'type' => $account->type,
                'debit' => $debit,
                'credit' => $credit,
                'balance' => round($account->isDebitNormal() ? $debit - $credit : $credit - $debit, 2),
            ];
        });
    }

    public static function rows(Collection $accounts): Collection
    {
        return $accounts->filter(fn ($a) => abs($a['balance']) >= 0.005)
            ->map(fn ($a) => ['code' => $a['code'], 'account' => $a['name'], 'amount' => $a['balance']])
            ->values();
    }

    public static function columns(string $amountLabel = 'Amount'): array
    {
        return [
            ['key' => 'code', 'label' => 'Code', 'format' => 'text'],
            ['key' => 'account', 'label' => 'Account', 'format' => 'text'],
            ['key' => 'amount', 'label' => $amountLabel, 'format' => 'money'],
        ];
    }
}
