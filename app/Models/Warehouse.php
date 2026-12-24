<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Warehouse extends Model
{
    protected $fillable = ['name', 'code', 'country_id', 'address', 'phone', 'manager', 'is_default', 'is_active'];

    protected $casts = ['is_default' => 'boolean', 'is_active' => 'boolean'];

    protected static function booted(): void
    {
        // Only one warehouse is the default; it fulfils orders and receives form edits.
        static::saved(function (Warehouse $warehouse) {
            if ($warehouse->is_default) {
                static::whereKeyNot($warehouse->id)->update(['is_default' => false]);
            }
        });
    }

    public static function default(): self
    {
        return static::where('is_default', true)->first()
            ?? static::where('is_active', true)->orderBy('id')->first()
            ?? static::create(['name' => 'Main Warehouse', 'code' => 'MAIN', 'is_default' => true]);
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(WarehouseStock::class);
    }
}
