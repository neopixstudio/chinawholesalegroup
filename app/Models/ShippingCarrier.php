<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class ShippingCarrier extends Model
{
    protected $fillable = ['name', 'code', 'logo', 'description', 'tracking_url', 'sort_order', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function rates(): HasMany
    {
        return $this->hasMany(ShippingRate::class);
    }

    public function logoUrl(): ?string
    {
        return $this->logo ? asset('storage/'.$this->logo) : null;
    }

    /** Short badge text shown when there is no logo, e.g. "MOV". */
    public function initials(): string
    {
        return Str::upper(Str::limit($this->code ?: $this->name, 3, ''));
    }
}
