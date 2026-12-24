<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomsDeclaration extends Model
{
    protected $fillable = ['be_number', 'date', 'purchase_order_id', 'hs_code_id', 'port', 'agent', 'assessable_value', 'customs_duty', 'regulatory_duty', 'supplementary_duty', 'vat', 'advance_income_tax', 'advance_tax', 'agent_fee', 'paid_from_account_id', 'notes'];

    protected $casts = ['date' => 'date'];

    protected static function booted(): void
    {
        // Its journal entries go with it.
        static::deleted(fn (CustomsDeclaration $record) => \App\Accounting\Ledger::clear($record));
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function hsCode(): BelongsTo
    {
        return $this->belongsTo(HsCode::class);
    }

    public function paidFrom(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'paid_from_account_id');
    }

    /** Duties that become part of the stock's cost (not recoverable). */
    public function costDuties(): float
    {
        return round((float) $this->customs_duty + (float) $this->regulatory_duty + (float) $this->supplementary_duty, 2);
    }

    public function totalPaid(): float
    {
        return round($this->costDuties() + (float) $this->vat + (float) $this->advance_income_tax + (float) $this->advance_tax + (float) $this->agent_fee, 2);
    }
}
