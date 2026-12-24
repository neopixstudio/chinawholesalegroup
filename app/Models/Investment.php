<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Investment extends Model
{
    protected $fillable = ['shareholder_id', 'investor_name', 'type', 'amount', 'currency', 'exchange_rate', 'account_id', 'date', 'interest_rate', 'maturity_date', 'reference', 'notes'];

    protected $casts = ['date' => 'date', 'maturity_date' => 'date'];

    protected static function booted(): void
    {
        // Its journal entries go with it.
        static::deleted(fn (Investment $record) => \App\Accounting\Ledger::clear($record));
    }

    public function shareholder(): BelongsTo
    {
        return $this->belongsTo(Shareholder::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public const TYPES = [
        'capital' => 'Capital contribution', 'loan_in' => 'Loan received', 'loan_repayment' => 'Loan repayment', 'withdrawal' => 'Capital withdrawal',
    ];

    public function investorName(): string
    {
        return $this->shareholder?->name ?? $this->investor_name ?? 'Unknown investor';
    }

    public function baseAmount(): float
    {
        return round((float) $this->amount * (float) $this->exchange_rate, 2);
    }
}
