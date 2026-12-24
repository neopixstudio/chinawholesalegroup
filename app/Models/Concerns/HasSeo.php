<?php

namespace App\Models\Concerns;

use App\Jobs\PingIndexNow;
use App\Models\SeoMeta;
use App\Models\SeoRedirect;
use App\Support\IndexNow;
use App\Support\Sitemap;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/**
 * Per-record SEO overrides + automatic 301 redirect when the public URL (slug) changes.
 * Models define seoUrl() returning their public address.
 */
trait HasSeo
{
    public static function bootHasSeo(): void
    {
        // Slug changed -> 301 from the old address (runs after the model's own slug logic).
        static::updated(function ($model) {
            if ($model->wasChanged('slug') && filled($old = $model->getOriginal('slug'))) {
                $previous = clone $model;
                $previous->slug = $old;
                SeoRedirect::track($previous->seoUrl(), $model->seoUrl(), 'Auto: ' . class_basename($model) . ' URL changed');
            }
        });

        static::saved(fn ($model) => static::queueSeoRefresh($model));

        static::deleting(function ($model) {
            // Moving to Trash keeps the SEO texts, so restoring brings them back.
            if (! method_exists($model, 'isForceDeleting') || $model->isForceDeleting()) {
                $model->seo()?->delete();
            }
        });

        static::deleted(fn ($model) => static::queueSeoRefresh($model));
    }

    /** URLs changed in this request; flushed once at the end (bulk imports send one ping). */
    private static array $changedSeoUrls = [];

    private static bool $seoFlushRegistered = false;

    protected static function queueSeoRefresh($model): void
    {
        try {
            self::$changedSeoUrls[] = $model->seoUrl();
        } catch (\Throwable) {
            // URL can't be built (e.g. missing slug) - nothing to announce.
        }

        if (self::$seoFlushRegistered) {
            return;
        }
        self::$seoFlushRegistered = true;

        app()->terminating(function () {
            Sitemap::flush();
            if (self::$changedSeoUrls && IndexNow::active()) {
                PingIndexNow::dispatch(array_values(array_unique(self::$changedSeoUrls)));
            }
            self::$changedSeoUrls = [];
            self::$seoFlushRegistered = false;
        });
    }

    public function seo(): MorphOne
    {
        return $this->morphOne(SeoMeta::class, 'seoable');
    }

    abstract public function seoUrl(): string;
}
