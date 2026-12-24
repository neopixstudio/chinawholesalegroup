<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Support\Pricing;
use App\Support\Seo;
use App\Support\Sitemap;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class SeoController extends Controller
{
    /** Sitemap index pointing at the per-type sitemaps. */
    public function sitemap(): Response
    {
        return $this->xml(view('frontend.seo.sitemap-index', ['files' => Sitemap::index()])->render());
    }

    public function sitemapPart(string $type, int $page = 1): Response
    {
        $urls = Sitemap::part($type, $page);
        abort_if($urls === null, 404);

        return $this->xml(view('frontend.seo.sitemap', ['urls' => $urls])->render());
    }

    public function robots(): Response
    {
        return response(Seo::robotsTxt(), 200, [
            'Content-Type'  => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    /** IndexNow ownership proof: /{key}.txt must return the key. */
    public function indexNowKey(string $key): Response
    {
        abort_unless($key === Seo::get('seo_indexnow_key'), 404);

        return response($key, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    /** Google Merchant Center / Meta catalog product feed (RSS 2.0 + g: namespace). */
    public function merchantFeed(): Response
    {
        abort_unless(Seo::enabled('seo_merchant_feed_enabled'), 404);

        $xml = Cache::remember('sitemap.v' . Cache::get('sitemap.version', 0) . '.merchant-feed', 21600, function () {
            $currency = Seo::currency();
            $items = [];

            Product::query()
                ->where('is_active', true)
                ->whereDoesntHave('seo', fn ($q) => $q->where('noindex', true))
                ->with(['images' => fn ($q) => $q->orderByDesc('is_primary'), 'category', 'subCategory', 'brand', 'variants', 'seo'])
                ->orderBy('id')
                ->chunk(500, function ($products) use (&$items, $currency) {
                    foreach ($products as $product) {
                        $images = $product->images->pluck('image_url')->filter()->values();
                        if ($images->isEmpty()) {
                            continue; // Google rejects items without an image
                        }

                        $variant = $product->variants->first();
                        $pricing = Pricing::unitPrice($product, $variant, 1, null);
                        $stock = $variant ? $product->variants->sum('stock') : $product->stock;
                        $regular = max((float) $pricing['regular'], (float) ($variant?->original_price ?? $product->original_price));

                        $items[] = [
                            'id'          => (string) $product->id,
                            'title'       => mb_substr($product->seo?->meta_title ?: $product->title, 0, 150),
                            'description' => mb_substr(Seo::plain($product->description, 5000) ?: ($product->seo?->meta_description ?: $product->title), 0, 5000),
                            'link'        => route('product.show', $product),
                            'image'       => $images->first(),
                            'additional'  => $images->slice(1, 10)->values()->all(),
                            'availability'=> ($stock === null || $stock > 0) ? 'in_stock' : 'out_of_stock',
                            'price'       => number_format($regular > $pricing['price'] ? $regular : $pricing['price'], 2, '.', '') . " {$currency}",
                            'sale_price'  => $regular > $pricing['price'] ? number_format($pricing['price'], 2, '.', '') . " {$currency}" : null,
                            'brand'       => $product->brand?->name,
                            'type'        => collect([$product->category?->name, $product->subCategory?->name])->filter()->implode(' > '),
                            'weight'      => $product->weight ? rtrim(rtrim(number_format((float) $product->weight, 3, '.', ''), '0'), '.') . ' kg' : null,
                        ];
                    }
                });

            return view('frontend.seo.merchant-feed', [
                'items'    => $items,
                'siteName' => Seo::siteName(),
                'country'  => strtoupper(Seo::get('seo_shipping_country', 'BD')),
            ])->render();
        });

        return $this->xml($xml);
    }

    private function xml(string $content): Response
    {
        return response($content, 200, [
            'Content-Type'  => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
            'X-Robots-Tag'  => 'noindex',
        ]);
    }
}
