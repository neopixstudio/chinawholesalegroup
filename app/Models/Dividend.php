<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Dividend extends Model
{
    protected $fillable = ['title', 'record_date', 'declared_at', 'per_share', 'withholding_percent', 'status', 'paid_from_account_id', 'paid_at', 'allocations', 'notes'];

    protected $casts = ['record_date' => 'date', 'declared_at' => 'date', 'paid_at' => 'date', 'allocations' => 'array'];

    protected static function booted(): void
    {
        // Its journal entries go with it.
        static::deleted(fn (Dividend $record) => \App\Accounting\Ledger::clear($record));
    }

    public function paidFrom(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'paid_from_account_id');
    }
}
