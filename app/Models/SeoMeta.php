<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Str;

class SeoMeta extends Model
{
    protected $table = 'seo_meta';

    protected $fillable = [
        'meta_title', 'meta_description', 'meta_keywords', 'focus_keyword', 'og_image',
        'canonical_url', 'noindex', 'nofollow', 'seo_content',
    ];

    protected $casts = ['noindex' => 'boolean', 'nofollow' => 'boolean'];

    protected $appends = ['og_image_url'];

    public function seoable(): MorphTo
    {
        return $this->morphTo();
    }

    public function getOgImageUrlAttribute(): ?string
    {
        if (! $this->og_image) {
            return null;
        }

        return Str::startsWith($this->og_image, ['http://', 'https://']) ? $this->og_image : asset('storage/' . $this->og_image);
    }
}
