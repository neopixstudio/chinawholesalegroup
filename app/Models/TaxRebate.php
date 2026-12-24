<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaxRebate extends Model
{
    protected $fillable = ['type', 'reference', 'claimed_at', 'amount', 'status', 'received_at', 'received_into_account_id', 'notes'];

    protected $casts = ['claimed_at' => 'date', 'received_at' => 'date'];

    protected static function booted(): void
    {
        // Its journal entries go with it.
        static::deleted(fn (TaxRebate $record) => \App\Accounting\Ledger::clear($record));
    }

    public function receivedInto(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'received_into_account_id');
    }
}
