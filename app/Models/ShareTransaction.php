<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShareTransaction extends Model
{
    protected $fillable = ['shareholder_id', 'counterparty_id', 'type', 'shares', 'price_per_share', 'account_id', 'date', 'reference', 'notes'];

    protected $casts = ['date' => 'date'];

    protected static function booted(): void
    {
        // Its journal entries go with it.
        static::deleted(fn (ShareTransaction $record) => \App\Accounting\Ledger::clear($record));
    }

    public function shareholder(): BelongsTo
    {
        return $this->belongsTo(Shareholder::class);
    }

    public function counterparty(): BelongsTo
    {
        return $this->belongsTo(Shareholder::class, 'counterparty_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }
}
