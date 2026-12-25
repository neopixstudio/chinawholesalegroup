<?php

namespace App\Mcp;

use App\Models\SeoRedirect;
use App\Models\TrackingEvent;
use App\Support\Seo;
use App\Support\Sitemap;
use App\Support\StoreSettings;
use App\Support\SystemSettings;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;

/** Keeps the live site in step after Claude changes something. */
class SiteCache
{
    /** Settings are cached; every other model clears its own cache when saved. */
    public function changed(string $model): void
    {
        if ($model === 'setting') {
            $this->forgetSettings();
        }
    }

    /**
     * Only the shop's own caches: the cache store also holds sign-in codes and rate limits, which must stay.
     *
     * @return list<string> what was cleared
     */
    public function clearAll(): array
    {
        $this->forgetSettings();
        Cache::forget(SeoRedirect::CACHE_KEY);
        Cache::forget(TrackingEvent::CACHE_KEY);
        Artisan::call('view:clear');

        return ['settings', 'SEO and sitemap', 'redirects', 'tracking events', 'compiled page templates'];
    }

    private function forgetSettings(): void
    {
        StoreSettings::flush();
        SystemSettings::flush();
        Seo::flush();
        Sitemap::flush();
    }
}
