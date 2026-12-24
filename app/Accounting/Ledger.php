<?php

namespace App\Accounting;

use App\Models\Account;
use App\Models\JournalEntry;
use App\Support\DocumentNumber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** Writes balanced double-entry journal entries. */
class Ledger
{
    /**
     * @param  array<int, array{0: string|int, 1: float, 2: float, 3?: string}>  $lines
     *         [account code (string) or id (int), debit, credit, memo]
     */
    public static function post(string $source, string $description, array $lines, ?Model $reference = null, $date = null): ?JournalEntry
    {
        $lines = collect($lines)
            ->map(fn ($line) => [
                'account_id' => is_int($line[0]) ? $line[0] : Account::idFor($line[0]),
                'debit' => round((float) $line[1], 2),
                'credit' => round((float) $line[2], 2),
                'memo' => $line[3] ?? null,
            ])
            ->filter(fn ($line) => $line['debit'] > 0 || $line['credit'] > 0)
            ->values();

        if ($lines->isEmpty()) {
            return null;
        }

        if (abs($lines->sum('debit') - $lines->sum('credit')) >= 0.005) {
            throw new InvalidArgumentException("Journal entry \"{$description}\" does not balance.");
        }

        return DB::transaction(function () use ($source, $description, $lines, $reference, $date) {
            $entry = JournalEntry::create([
                'number' => DocumentNumber::next('JE', JournalEntry::class),
                'date' => $date ?? now()->toDateString(),
                'description' => $description,
                'source' => $source,
                'reference_type' => $reference?->getMorphClass(),
                'reference_id' => $reference?->getKey(),
            ]);
            $entry->lines()->createMany($lines->all());

            return $entry;
        });
    }

    /**
     * Posts the opposite of whatever a document's entries still add up to, so they
     * net to zero. Entries already reversed are left alone. Returns the amount reversed.
     */
    public static function reverse(Model $reference, string $description): float
    {
        $entries = JournalEntry::with('lines')
            ->where('reference_type', $reference->getMorphClass())
            ->where('reference_id', $reference->getKey())
            ->get();

        $reversed = 0.0;
        foreach ($entries->groupBy('source') as $source => $group) {
            $lines = $group->flatMap->lines->groupBy('account_id')
                ->map(fn ($lines, $account) => [(int) $account, round($lines->sum('debit') - $lines->sum('credit'), 2)])
                ->map(fn ($line) => [$line[0], max(-$line[1], 0), max($line[1], 0)])
                ->values()->all();
            $reversed += (float) self::post($source, $description, $lines, $reference)?->lines()->sum('debit');
        }

        return $reversed;
    }

    /** Removes the entries a document posted, e.g. before re-posting an edited expense. */
    public static function clear(Model $reference, ?string $source = null): void
    {
        JournalEntry::where('reference_type', $reference->getMorphClass())
            ->where('reference_id', $reference->getKey())
            ->when($source, fn ($q) => $q->where('source', $source))
            ->get()
            ->each->delete();
    }
}
