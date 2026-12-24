<?php

namespace App\Services\Alibaba;

use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Copies a 1688 offer into the local catalogue.
 *
 * A product is matched by source="1688" and its 1688 ID, so running the sync again
 * updates the same row (title, price, stock, minimum quantity and images) instead of
 * creating a duplicate. Imported products start as wholesale-only and active.
 */
class ProductSyncService
{
    public function __construct(private Client1688 $client) {}

    /**
     * @return array{product: Product, created: bool}
     */
    public function sync(string|int $externalId, ?int $categoryId = null): array
    {
        $info = $this->client->product($externalId);
        $data = $this->map($info, (string) $externalId, $categoryId);
        $images = $data['_images'];
        unset($data['_images']);

        return DB::transaction(function () use ($externalId, $data, $images) {
            $product = Product::withTrashed()->where('source', '1688')
                ->where('external_id', (string) $externalId)
                ->first();

            if ($product?->trashed()) {
                throw new \RuntimeException("\"{$product->title}\" is in Trash. Restore it before syncing.");
            }

            $created = ! $product;

            if ($product) {
                // Keep the existing URL so links and bookmarks stay valid.
                // Nor does a price and stock update publish a draft or hidden product.
                unset($data['slug'], $data['is_active']);
                $product->update($data);
                \App\Inventory\Costing::catchUpProduct($product);
            } else {
                $product = Product::create($data);
            }

            $this->syncImages($product, $images);

            return ['product' => $product->fresh(), 'created' => $created];
        });
    }

    /**
     * @param  array<string, mixed>  $info
     * @return array<string, mixed>
     */
    private function map(array $info, string $externalId, ?int $categoryId): array
    {
        $title = trim((string) ($info['subject'] ?? ''));
        if ($title === '') {
            $title = '1688 product '.$externalId;
        }

        $sale = is_array($info['saleInfo'] ?? null) ? $info['saleInfo'] : [];
        $ranges = collect($sale['priceRanges'] ?? [])->filter(fn ($range) => isset($range['price']))->sortBy('startQuantity')->values();

        $price = (float) ($ranges->first()['price'] ?? 0);
        $minimum = (int) ($sale['minOrderQuantity'] ?? ($ranges->first()['startQuantity'] ?? 1));

        $stock = (int) ($sale['amountOnSale'] ?? 0);
        if ($stock <= 0) {
            $stock = (int) collect($info['skuInfos'] ?? [])->sum(fn ($sku) => (int) ($sku['amountOnSale'] ?? 0));
        }

        $rate = (float) config('services.1688.price_rate', 1) ?: 1;
        $markup = (float) config('services.1688.markup_percent', 0);
        $selling = round($price * $rate * (1 + $markup / 100), 2);

        $plain = trim(strip_tags((string) ($info['description'] ?? '')));
        $short = $plain !== '' ? Str::limit($plain, 280) : null;

        $weightGrams = (float) ($info['shippingInfo']['unitWeight'] ?? 0);

        $slug = Str::slug($title);
        if ($slug === '') {
            $slug = '1688-'.$externalId;
        }

        $images = $this->imageUrls($info);

        return [
            'category_id' => $categoryId,
            'title' => Str::limit($title, 250, ''),
            'slug' => $slug.'-1688-'.$externalId,
            'short_description' => $short,
            'description' => $plain !== '' ? '<p>'.nl2br(e(Str::limit($plain, 5000, ''))).'</p>' : null,
            'base_price' => $selling,
            'original_price' => null,
            // What the goods cost us: the 1688 price without our markup.
            'cost_price' => round($price * $rate, 2),
            'weight' => $weightGrams > 0 ? round($weightGrams / 1000, 3) : null,
            'stock' => max(0, $stock),
            'is_active' => true,
            // 1688 is a sourcing channel: show on wholesale first, retail can be switched on in admin.
            'is_wholesale' => true,
            'is_retail' => false,
            'wholesale_min_qty' => max(1, $minimum),
            'source' => '1688',
            'external_id' => $externalId,
            'synced_at' => now(),
            '_images' => $images,
        ];
    }

    /**
     * @param  array<string, mixed>  $info
     * @return array<int, string>
     */
    private function imageUrls(array $info): array
    {
        $raw = $info['image']['images'] ?? [];
        if (is_string($raw)) {
            $raw = [$raw];
        }

        $urls = [];
        foreach ((array) $raw as $entry) {
            if (is_string($entry) && str_starts_with(ltrim($entry), '[')) {
                $decoded = json_decode($entry, true);
                $entry = is_array($decoded) ? $decoded : [$entry];
            }

            foreach ((array) $entry as $path) {
                if (! is_string($path) || trim($path) === '') {
                    continue;
                }

                $path = trim($path);
                $urls[] = Str::startsWith($path, ['http://', 'https://'])
                    ? $path
                    : 'https://cbu01.alicdn.com/'.ltrim($path, '/');
            }
        }

        $urls = array_values(array_unique($urls));

        if (empty($urls) && ! empty($info['imageUrl'])) {
            $urls[] = (string) $info['imageUrl'];
        }

        return $urls;
    }

    /**
     * @param  array<int, string>  $urls
     */
    private function syncImages(Product $product, array $urls): void
    {
        if (empty($urls)) {
            return;
        }

        $existing = $product->images()->pluck('image_path')->all();

        foreach ($urls as $index => $url) {
            if (in_array($url, $existing, true)) {
                continue;
            }

            $product->images()->create([
                'image_path' => $url,
                'is_primary' => $index === 0 && empty($existing),
            ]);
        }

        if ($product->images()->where('is_primary', true)->doesntExist()) {
            $product->images()->oldest('id')->first()?->update(['is_primary' => true]);
        }
    }
}
