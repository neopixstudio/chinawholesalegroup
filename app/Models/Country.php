<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Country extends Model
{
    protected $fillable = ['name', 'code', 'phone_code', 'currency_code', 'is_market', 'sort_order', 'is_active'];

    protected $casts = ['is_active' => 'boolean', 'is_market' => 'boolean'];

    public function states(): HasMany
    {
        return $this->hasMany(State::class);
    }
}
