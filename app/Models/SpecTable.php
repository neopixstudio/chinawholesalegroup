<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class SpecTable extends Model
{
    protected $fillable = ['name', 'description'];

    public function specGroups(): BelongsToMany
    {
        return $this->belongsToMany(SpecGroup::class);
    }
}
