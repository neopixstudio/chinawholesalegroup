<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Discount extends Model
{
    protected $fillable = ['title', 'code', 'discount_type', 'value', 'min_order_amount', 'usage_limit', 'per_customer_limit', 'used_count', 'starts_at', 'ends_at', 'is_active'];

    protected $casts = ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'is_active' => 'boolean'];

    public function getStatusAttribute(): string
    {
        if (!$this->is_active) {
            return 'inactive';
        }
        if ($this->starts_at && $this->starts_at->isFuture()) {
            return 'upcoming';
        }
        if ($this->ends_at && $this->ends_at->isPast()) {
            return 'expired';
        }
        if ($this->usage_limit !== null && $this->used_count >= $this->usage_limit) {
            return 'used_up';
        }

        return 'active';
    }

    /**
     * Checkouts this customer has completed with the code (cancelled orders give the use back).
     * One checkout can become two orders (air and sea), which share a created_at.
     */
    public function usesBy(?User $user): int
    {
        if (! $user) {
            return 0;
        }

        return Order::where('user_id', $user->id)
            ->whereRaw('LOWER(coupon_code) = ?', [strtolower($this->code)])
            ->whereNotIn('status', Order::VOID)
            ->distinct()
            ->count('created_at');
    }
}
