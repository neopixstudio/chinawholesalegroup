<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShippingContentType extends Model
{
    protected $fillable = ['name', 'description', 'is_default', 'sort_order', 'is_active'];

    protected $casts = ['is_default' => 'boolean', 'is_active' => 'boolean'];

    protected static function booted(): void
    {
        // Only one content type is pre-selected on the calculator.
        static::saved(function (ShippingContentType $type) {
            if ($type->is_default) {
                static::whereKeyNot($type->id)->update(['is_default' => false]);
            }
        });
    }
}
