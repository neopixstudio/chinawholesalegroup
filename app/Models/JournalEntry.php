<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class JournalEntry extends Model
{
    protected $fillable = ['number', 'date', 'description', 'source', 'reference_type', 'reference_id'];

    protected $casts = ['date' => 'date'];

    public const SOURCES = [
        'manual' => 'Manual', 'sale' => 'Sale', 'receipt' => 'Customer payment', 'cogs' => 'Cost of sale', 'purchase' => 'Purchase',
        'supplier_payment' => 'Supplier payment', 'stock_adjustment' => 'Stock adjustment', 'expense' => 'Expense', 'vendor_payout' => 'Vendor payout', 'affiliate_payout' => 'Affiliate payout', 'equity' => 'Equity & investment', 'customs' => 'Customs', 'tax' => 'Tax',
    ];

    public function lines(): HasMany
    {
        return $this->hasMany(JournalLine::class);
    }

    /** The order behind a sale, cost or receipt entry; check reference_type, as other documents share the column. */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'reference_id');
    }

    /** Entries whose order no longer exists. */
    public function scopeWithoutOrder($query)
    {
        return $query->where('reference_type', (new Order)->getMorphClass())
            ->whereNotIn('reference_id', Order::query()->select('id'));
    }

    public function reference(): MorphTo
    {
        return $this->morphTo();
    }
}
