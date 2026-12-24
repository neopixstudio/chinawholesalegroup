<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

/**
 * Seller earnings and affiliate commissions: pending until the order is delivered
 * and the hold period has passed, then available to withdraw.
 */
trait EarnsMoney
{
    public const STATUSES = ['pending' => 'Pending', 'available' => 'Available', 'cancelled' => 'Cancelled'];

    /** Money that can be withdrawn now: marked available, or pending with its hold period over. */
    public function scopeAvailable(Builder $query): void
    {
        $query->where(fn ($q) => $q->where('status', 'available')
            ->orWhere(fn ($q) => $q->where('status', 'pending')->whereNotNull('available_at')->where('available_at', '<=', now())));
    }

    /** Money still on its way: the order isn't delivered yet, or the hold period is running. */
    public function scopeUpcoming(Builder $query): void
    {
        $query->where('status', 'pending')->where(fn ($q) => $q->whereNull('available_at')->orWhere('available_at', '>', now()));
    }

    /** The status as the payee sees it, with due pending rows shown as available. */
    public function getDisplayStatusAttribute(): string
    {
        if ($this->status === 'pending' && $this->available_at && $this->available_at->isPast()) {
            return 'available';
        }

        return $this->status;
    }
}
