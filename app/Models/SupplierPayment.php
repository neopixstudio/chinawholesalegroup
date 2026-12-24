<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupplierPayment extends Model
{
    protected $fillable = ['supplier_id', 'purchase_order_id', 'paid_from_account_id', 'date', 'currency', 'foreign_amount', 'exchange_rate', 'amount', 'reference', 'notes'];

    protected $casts = ['date' => 'date'];

    /**
     * How much of the payable this settles, in base currency. A foreign-currency
     * payment against an order clears it at the order's rate; the difference to
     * today's rate is an exchange gain or loss.
     */
    public function payableRelief(): float
    {
        $order = $this->purchaseOrder;
        if ($this->foreign_amount && $order && $order->currency === $this->currency && $order->currency !== 'BDT') {
            return round((float) $this->foreign_amount * (float) $order->exchange_rate, 2);
        }

        return (float) $this->amount;
    }

    protected static function booted(): void
    {
        // Its journal entry goes with it.
        static::deleted(fn (SupplierPayment $record) => \App\Accounting\Ledger::clear($record));
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function paidFrom(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'paid_from_account_id');
    }
}
