<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class Expense extends Model
{
    protected $fillable = ['date', 'account_id', 'paid_from_account_id', 'amount', 'payee', 'reference', 'receipt', 'notes'];

    protected $casts = ['date' => 'date'];

    protected static function booted(): void
    {
        // Its journal entry goes with it.
        static::deleted(function (Expense $record) {
            \App\Accounting\Ledger::clear($record);
            self::discard($record->receipt);
        });
        static::updated(fn (Expense $record) => $record->wasChanged('receipt') && self::discard($record->getOriginal('receipt')));
    }

    /** Deletes a receipt that is no longer used, once the change to the expense is certain. */
    private static function discard(?string $receipt): void
    {
        if ($receipt) {
            DB::afterCommit(fn () => Storage::disk('local')->delete($receipt));
        }
    }

    public function getReceiptUrlAttribute(): ?string
    {
        return $this->receipt ? route('admin.accounting.expenses.receipt', $this, false) : null;
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function paidFrom(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'paid_from_account_id');
    }
}
