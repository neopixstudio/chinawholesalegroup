<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shareholder extends Model
{
    protected $fillable = ['name', 'type', 'national_id', 'tin', 'email', 'phone', 'address', 'is_director', 'designation', 'joined_at', 'notes', 'is_active'];

    protected $casts = ['is_director' => 'boolean', 'is_active' => 'boolean', 'joined_at' => 'date'];

    public function shareTransactions(): HasMany
    {
        return $this->hasMany(ShareTransaction::class);
    }

    public function investments(): HasMany
    {
        return $this->hasMany(Investment::class);
    }

    /** Shares held now: issued and received by transfer, less transferred away and bought back. */
    public function sharesHeld(?\DateTimeInterface $asOf = null): int
    {
        $own = ShareTransaction::where('shareholder_id', $this->id)->when($asOf, fn ($q) => $q->whereDate('date', '<=', $asOf));
        $received = ShareTransaction::where('counterparty_id', $this->id)->where('type', 'transfer')->when($asOf, fn ($q) => $q->whereDate('date', '<=', $asOf));

        return (int) (clone $own)->where('type', 'issue')->sum('shares')
            + (int) $received->sum('shares')
            - (int) (clone $own)->whereIn('type', ['transfer', 'buyback'])->sum('shares');
    }
}
