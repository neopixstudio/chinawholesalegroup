<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductAttribute extends Model
{
    protected $fillable = ['name', 'slug', 'display_layout', 'values', 'is_searchable', 'is_comparable', 'sort_order'];

    protected $casts = ['values' => 'array', 'is_searchable' => 'boolean', 'is_comparable' => 'boolean'];
}
