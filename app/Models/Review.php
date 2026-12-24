<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    public const SOURCE_CUSTOMER = 'customer';

    /** Typed in by staff from the admin panel: shown with a label, never counted in ratings. */
    public const SOURCE_STORE = 'store';

    protected $fillable = ['product_id', 'user_id', 'source', 'verified_purchase', 'customer_name', 'rating', 'comment', 'status'];

    protected $casts = ['rating' => 'integer', 'verified_purchase' => 'boolean'];

    /** Did this customer receive (delivered order) this product? */
    public static function hasPurchased(?User $user, Product $product): bool
    {
        return $user !== null && $user->ownOrders()
            ->where('status', 'delivered')
            ->whereHas('items', fn ($q) => $q->where('product_id', $product->id))
            ->exists();
    }

    public function scopeFromCustomers($query)
    {
        return $query->where('source', self::SOURCE_CUSTOMER);
    }

    public function isFromStore(): bool
    {
        return $this->source === self::SOURCE_STORE;
    }

    protected static function booted(): void
    {
        // Keep the product's displayed rating in sync with its approved reviews.
        static::saved(fn (Review $review) => $review->product?->refreshRating());
        static::deleted(fn (Review $review) => $review->product?->refreshRating());
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
