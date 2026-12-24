<?php

namespace App\Models;

use App\Models\Concerns\HasSeo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    use HasSeo;
    protected $fillable = ['title', 'slug', 'subtitle', 'content', 'meta_title', 'meta_description', 'is_published'];

    protected $casts = ['is_published' => 'boolean'];

    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function getUrlAttribute(): string
    {
        return $this->seoUrl();
    }

    /** Built-in pages (about, policies) live at their own routes instead of /page/{slug}. */
    public const BUILT_IN_ROUTES = [
        'about' => 'about',
        'about-us' => 'about',
        'privacy-policy' => 'privacy',
        'privacy' => 'privacy',
        'terms-conditions' => 'terms',
        'terms' => 'terms',
        'shipping-policy' => 'shipping.policy',
        'refund-policy' => 'refund.policy',
        'shipping-return-policy' => 'shipping',
    ];

    public function isBuiltIn(): bool
    {
        return isset(self::BUILT_IN_ROUTES[$this->slug]);
    }

    public function seoUrl(): string
    {
        return $this->isBuiltIn() ? route(self::BUILT_IN_ROUTES[$this->slug]) : route('page.show', $this);
    }
}
