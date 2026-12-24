<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SpecGroup extends Model
{
    protected $fillable = ['name', 'description'];

    public function specAttributes(): HasMany
    {
        return $this->hasMany(SpecAttribute::class);
    }

    public function specTables(): BelongsToMany
    {
        return $this->belongsToMany(SpecTable::class);
    }
}
