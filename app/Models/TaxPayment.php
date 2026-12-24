<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaxPayment extends Model
{
    protected $fillable = ['type', 'period', 'date', 'amount', 'credit_used', 'paid_from_account_id', 'challan_number', 'notes'];

    protected $casts = ['date' => 'date'];

    protected static function booted(): void
    {
        // Its journal entries go with it.
        static::deleted(fn (TaxPayment $record) => \App\Accounting\Ledger::clear($record));
    }

    public function paidFrom(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'paid_from_account_id');
    }
}
