<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SpecAttribute extends Model
{
    protected $fillable = ['spec_group_id', 'name', 'type', 'options', 'default_value'];

    protected $casts = ['options' => 'array'];

    public function specGroup(): BelongsTo
    {
        return $this->belongsTo(SpecGroup::class);
    }
}
