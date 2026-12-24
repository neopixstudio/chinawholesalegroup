<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tax extends Model
{
    protected $table = 'taxes';

    protected $fillable = ['name', 'percentage', 'priority', 'is_default', 'is_active'];

    protected $casts = ['is_default' => 'boolean', 'is_active' => 'boolean'];

    /** The rate charged at checkout and split out of sales in the books; null means no VAT. */
    public static function current(): ?self
    {
        return static::where('is_active', true)->where('is_default', true)->first();
    }

    protected static function booted(): void
    {
        // Only one tax can be the default.
        static::saved(function (Tax $tax) {
            if ($tax->is_default) {
                static::where('id', '!=', $tax->id)->update(['is_default' => false]);
            }
        });
    }
}
