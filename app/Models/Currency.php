<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Currency extends Model
{
    protected $fillable = ['code', 'name', 'symbol', 'decimals', 'is_base', 'is_active'];

    protected $casts = ['is_base' => 'boolean', 'is_active' => 'boolean'];

    public function rates(): HasMany
    {
        return $this->hasMany(ExchangeRate::class);
    }
}
