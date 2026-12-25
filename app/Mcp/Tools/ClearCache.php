<?php

namespace App\Mcp\Tools;

use App\Mcp\ModelRegistry;
use App\Mcp\SiteCache;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[Name('clear_cache')]
#[Description('Clear the live site\'s caches (settings, SEO and sitemap, redirects, compiled page templates). Use it when a change does not show on the site yet. Harmless: the site rebuilds its caches as pages are visited.')]
#[IsIdempotent]
class ClearCache extends ShopTool
{
    protected function run(Request $request, ModelRegistry $registry): array
    {
        return ['cleared' => app(SiteCache::class)->clearAll()];
    }
}
