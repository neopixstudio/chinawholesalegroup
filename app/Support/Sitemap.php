<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Models\Seller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;

/**
 * Sitemap index + per-type sitemaps, cached. Records marked "noindex"
 * in the SEO manager (or with a custom canonical) are left out.
 */
class Sitemap
{
    public const PER_FILE = 2000;

    private const TTL = 21600; // 6 hours

    /** Cache keys include a version so flush() invalidates everything at once. */
    public static function flush(): void
    {
        Cache::forever('sitemap.version', (int) Cache::get('sitemap.version', 0) + 1);
    }

    private static function key(string $name): string
    {
        return 'sitemap.v' . Cache::get('sitemap.version', 0) . '.' . $name;
    }

    /** @return array<int, array{loc: string, lastmod: ?string}> */
    public static function index(): array
    {
        return Cache::remember(self::key('index'), self::TTL, function () {
            $files = [];

            if (Seo::enabled('seo_sitemap_pages')) {
                $files[] = ['loc' => route('sitemap.part', ['type' => 'pages', 'page' => 1]), 'lastmod' => Page::max('updated_at')];
            }
            if (Seo::enabled('seo_sitemap_categories') && Category::exists()) {
                $files[] = ['loc' => route('sitemap.part', ['type' => 'categories', 'page' => 1]), 'lastmod' => Category::max('updated_at')];
            }
            if (Seo::enabled('seo_sitemap_stores') && self::stores()->exists()) {
                $files[] = ['loc' => route('sitemap.part', ['type' => 'stores', 'page' => 1]), 'lastmod' => self::stores()->max('updated_at')];
            }
            if (Seo::enabled('seo_sitemap_products')) {
                $pages = (int) ceil(self::products()->count() / self::PER_FILE);
                for ($i = 1; $i <= $pages; $i++) {
                    $files[] = ['loc' => route('sitemap.part', ['type' => 'products', 'page' => $i]), 'lastmod' => self::products()->max('updated_at')];
                }
            }

            return array_map(fn ($f) => ['loc' => $f['loc'], 'lastmod' => $f['lastmod'] ? \Illuminate\Support\Carbon::parse($f['lastmod'])->toAtomString() : null], $files);
        });
    }

    /** @return array<int, array{loc: string, lastmod: ?string, images?: string[]}>|null */
    public static function part(string $type, int $page): ?array
    {
        return Cache::remember(self::key("{$type}.{$page}"), self::TTL, fn () => match ($type) {
            'pages'      => Seo::enabled('seo_sitemap_pages') ? self::pages() : null,
            'categories' => Seo::enabled('seo_sitemap_categories') ? self::categories() : null,
            'stores'     => Seo::enabled('seo_sitemap_stores') ? self::storeUrls() : null,
            'products'   => Seo::enabled('seo_sitemap_products') ? self::productUrls($page) : null,
            default      => null,
        });
    }

    /** Every indexable URL (used for IndexNow bulk submit). */
    public static function allUrls(): array
    {
        $urls = [route('home')];
        foreach (['pages', 'categories', 'stores'] as $type) {
            foreach (self::part($type, 1) ?? [] as $u) {
                $urls[] = $u['loc'];
            }
        }
        $pages = (int) ceil(self::products()->count() / self::PER_FILE);
        for ($i = 1; $i <= $pages; $i++) {
            foreach (self::part('products', $i) ?? [] as $u) {
                $urls[] = $u['loc'];
            }
        }

        return array_values(array_unique($urls));
    }

    // ------------------------------------------------------------------

    private static function indexable(Builder $query): Builder
    {
        return $query->whereDoesntHave('seo', fn ($q) => $q->where('noindex', true)->orWhere(fn ($q) => $q->whereNotNull('canonical_url')->where('canonical_url', '!=', '')));
    }

    private static function products(): Builder
    {
        return self::indexable(Product::query()->where('is_active', true));
    }

    private static function stores(): Builder
    {
        return self::indexable(Seller::query()->where('store_status', 'published')->whereNotNull('verified_at'));
    }

    private static function pages(): array
    {
        $urls = [['loc' => route('home'), 'lastmod' => null, 'priority' => '1.0', 'changefreq' => 'daily']];
        $urls[] = ['loc' => route('products'), 'lastmod' => null, 'priority' => '0.8', 'changefreq' => 'daily'];
        $urls[] = ['loc' => route('contact'), 'lastmod' => null];

        $seen = array_column($urls, 'loc');
        foreach (self::indexable(Page::published())->get() as $page) {
            $loc = $page->seoUrl();
            if (! in_array($loc, $seen, true)) {
                $urls[] = ['loc' => $loc, 'lastmod' => $page->updated_at?->toAtomString()];
                $seen[] = $loc;
            }
        }
        // Built-in pages that use their template (no Page record yet).
        foreach (['about', 'privacy', 'terms', 'shipping', 'shipping.policy', 'refund.policy'] as $name) {
            $loc = route($name);
            if (! in_array($loc, $seen, true)) {
                $urls[] = ['loc' => $loc, 'lastmod' => null];
                $seen[] = $loc;
            }
        }

        return $urls;
    }

    private static function categories(): array
    {
        return self::indexable(Category::query())->get(['id', 'slug', 'updated_at'])
            ->map(fn ($c) => ['loc' => route('category', $c), 'lastmod' => $c->updated_at?->toAtomString(), 'changefreq' => 'daily', 'priority' => '0.8'])
            ->all();
    }

    private static function storeUrls(): array
    {
        return self::stores()->get(['id', 'slug', 'updated_at'])
            ->map(fn ($s) => ['loc' => route('store.show', $s), 'lastmod' => $s->updated_at?->toAtomString()])
            ->all();
    }

    private static function productUrls(int $page): ?array
    {
        $withImages = Seo::enabled('seo_sitemap_images');

        $products = self::products()
            ->when($withImages, fn ($q) => $q->with(['images' => fn ($q) => $q->orderByDesc('is_primary')]))
            ->orderBy('id')
            ->forPage($page, self::PER_FILE)
            ->get(['id', 'slug', 'updated_at']);

        if ($products->isEmpty() && $page > 1) {
            return null;
        }

        return $products->map(fn ($p) => [
            'loc'     => route('product.show', $p),
            'lastmod' => $p->updated_at?->toAtomString(),
            'images'  => $withImages ? $p->images->take(10)->pluck('image_url')->filter()->values()->all() : [],
        ])->all();
    }
}
