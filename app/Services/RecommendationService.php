<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductImage;
use App\Support\ImageEmbedding;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Session;

class RecommendationService
{
    public function __construct(
        private CartService $cart,
        private WishlistService $wishlist
    ) {}

    /** Track recently viewed products. Call this on product details page view. */
    public function trackView(int $productId): void
    {
        $viewed = Session::get('recently_viewed', []);
        
        // Remove duplicate if exists, prepending to put it first
        $viewed = array_diff($viewed, [$productId]);
        array_unshift($viewed, $productId);
        
        // Keep the last 30 viewed items (the History page lists them)
        $viewed = array_slice($viewed, 0, 30);
        
        Session::put('recently_viewed', $viewed);
    }

    /** How much each kind of signal pulls the shopper's taste vector. */
    private const WEIGHT_CART = 3.0;
    private const WEIGHT_WISHLIST = 2.0;
    private const WEIGHT_VIEWED = 1.5;

    /** Each older view counts this much less than the one after it. */
    private const VIEW_DECAY = 0.85;

    /** Matches weaker than this aren't shown as AI picks. */
    private const MIN_MATCH = 0.2;

    /** 0 = pure relevance, 1 = pure variety (MMR diversity penalty). */
    private const DIVERSITY = 0.3;

    /** How long per-product vectors stay cached, in seconds. */
    private const VECTOR_CACHE_TTL = 600;

    /**
     * Suggestions for the storefront: 4 product cards.
     *
     * AI path: Voyage embeddings (photo + title + category) of the products this shopper
     * put in their cart, wishlisted or viewed are blended into one taste vector, and the
     * catalogue is ranked by similarity to it. No API call is made: it uses the vectors
     * already stored for search by photo.
     * Falls back to simple rules when the catalogue isn't indexed or the shopper has no history.
     *
     * @return array{ai: bool, items: array<int, array>}
     */
    public function suggestions(?int $categoryId = null): array
    {
        $ai = $this->aiSuggestions($categoryId);
        if ($ai) {
            return ['ai' => true, 'items' => $ai];
        }

        return ['ai' => false, 'items' => $this->rulePicks($categoryId)];
    }

    /** @return array<int, array> empty when the AI path can't produce 4 good picks */
    private function aiSuggestions(?int $categoryId): array
    {
        $vectors = $this->productVectors();
        if (! $vectors) {
            return [];
        }

        // 1. Seeds with weights. The same product in several lists keeps its strongest reason.
        $seeds = [];
        $addSeed = function (int $id, float $weight, string $source) use (&$seeds, $vectors) {
            if (! isset($vectors[$id])) {
                return;
            }
            if (! isset($seeds[$id]) || $seeds[$id]['weight'] < $weight) {
                $seeds[$id] = ['weight' => $weight, 'source' => $source];
            }
        };
        foreach (collect($this->cart->items())->pluck('product_id')->unique() as $id) {
            $addSeed((int) $id, self::WEIGHT_CART, 'cart');
        }
        foreach ($this->wishlist->ids() as $id) {
            $addSeed((int) $id, self::WEIGHT_WISHLIST, 'wishlist');
        }
        foreach (array_values(Session::get('recently_viewed', [])) as $i => $id) {
            $addSeed((int) $id, self::WEIGHT_VIEWED * (self::VIEW_DECAY ** $i), 'viewed');
        }
        if (! $seeds) {
            return [];
        }

        // 2. Taste vector = weighted mean of the seed vectors.
        $taste = null;
        foreach ($seeds as $id => $seed) {
            foreach ($vectors[$id] as $i => $v) {
                $taste[$i] = ($taste[$i] ?? 0.0) + $v * $seed['weight'];
            }
        }
        $taste = $this->normalize($taste);

        // 3. Score active, unseen candidates.
        $candidateIds = Product::where('is_active', true)
            ->whereKey(array_keys($vectors))
            ->whereKeyNot(array_keys($seeds))
            ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
            ->pluck('id');

        $scores = [];
        foreach ($candidateIds as $id) {
            $score = ImageEmbedding::similarity($taste, $vectors[$id]);
            if ($score >= self::MIN_MATCH) {
                $scores[$id] = $score;
            }
        }
        if (count($scores) < 4) {
            return [];
        }

        // 4. Pick 4 relevant but varied products (maximal marginal relevance).
        $picked = [];
        while (count($picked) < 4 && $scores) {
            $best = null;
            $bestValue = -INF;
            foreach ($scores as $id => $score) {
                $redundancy = 0.0;
                foreach (array_keys($picked) as $p) {
                    $redundancy = max($redundancy, ImageEmbedding::similarity($vectors[$id], $vectors[$p]));
                }
                $value = (1 - self::DIVERSITY) * $score - self::DIVERSITY * $redundancy;
                if ($value > $bestValue) {
                    [$best, $bestValue] = [$id, $value];
                }
            }
            $picked[$best] = $scores[$best];
            unset($scores[$best]);
        }

        // 5. Explain each pick by the seed product it's closest to.
        $seedTitles = Product::whereKey(array_keys($seeds))->pluck('title', 'id');
        $products = Product::with('images')->whereKey(array_keys($picked))->get()->keyBy('id');

        $items = [];
        foreach ($picked as $id => $score) {
            $closest = collect(array_keys($seeds))
                ->sortByDesc(fn ($s) => ImageEmbedding::similarity($vectors[$id], $vectors[$s]))
                ->first();
            [$tag, $color] = match ($seeds[$closest]['source']) {
                'cart'     => ['Goes with your cart', 'bg-teal-100 text-teal-800'],
                'wishlist' => ['Like your wishlist', 'bg-pink-100 text-pink-800'],
                default    => ['Because you viewed', 'bg-yellow-100 text-yellow-800'],
            };

            $item = $this->formatRecommendation(
                $products[$id],
                $tag,
                $color,
                // Cosine scores sit in a narrow band; stretch them to a readable percentage.
                min(99, (int) round(50 + 50 * $score)) . '% match',
                'bg-green-100 text-green-700'
            );
            $item['reason'] = $seedTitles[$closest] ?? null;
            $items[] = $item;
        }

        return $items;
    }

    /**
     * One unit vector per product: the mean of its indexed photo embeddings.
     * Cached briefly so storefront pages don't decode every vector on each request.
     *
     * @return array<int, array<float>>
     */
    private function productVectors(): array
    {
        $model = ImageEmbedding::model();

        $packed = Cache::remember('recommendations:vectors:' . $model, self::VECTOR_CACHE_TTL, function () use ($model) {
            $sums = [];
            ProductImage::whereNotNull('embedding')
                ->where('embedding_model', $model)
                ->select(['id', 'product_id', 'embedding'])
                ->each(function (ProductImage $image) use (&$sums) {
                    foreach (ImageEmbedding::unpack($image->embedding) as $i => $v) {
                        $sums[$image->product_id][$i] = ($sums[$image->product_id][$i] ?? 0.0) + $v;
                    }
                });

            // base64: the database cache store keeps values as text.
            return array_map(fn ($sum) => base64_encode(ImageEmbedding::pack($this->normalize($sum))), $sums);
        });

        return array_map(fn ($b64) => ImageEmbedding::unpack(base64_decode($b64)), $packed);
    }

    private function normalize(array $vector): array
    {
        $length = sqrt(array_sum(array_map(fn ($v) => $v * $v, $vector))) ?: 1.0;

        return array_map(fn ($v) => $v / $length, $vector);
    }

    /** Rule-based fallback picks (exactly 4 items) used when AI suggestions aren't available. */
    private function rulePicks(?int $categoryId = null): array
    {
        // 1. Gather behavioral seed items
        $cartProductIds = collect($this->cart->items())->pluck('product_id')->toArray();
        $wishlistProductIds = $this->wishlist->ids();
        $recentlyViewed = Session::get('recently_viewed', []);

        // 2. Fetch seed products to determine category affinities
        $seedProductIds = array_unique(array_merge($cartProductIds, $wishlistProductIds, $recentlyViewed));
        $seedProducts = Product::whereIn('id', $seedProductIds)->get();
        
        $affinityCategoryIds = $seedProducts->pluck('category_id')->unique()->toArray();
        $affinitySubCategoryIds = $seedProducts->pluck('sub_category_id')->filter()->unique()->toArray();

        // 3. Query candidates (exclude seed products to suggest new items)
        $query = Product::where('is_active', true)
            ->whereNotIn('id', $seedProductIds);

        // If indexByCategory is viewed, limit suggestions to that category
        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }

        // Fetch products matching category/subcategory affinities, or general ones
        $candidates = $query->with('images')->get();

        // If we don't have enough candidates, fall back to all active products
        if ($candidates->count() < 4) {
            $candidates = Product::where('is_active', true)->with('images')->get();
        }

        // 4. Score & build 4 distinct recommendation tags:
        // A. Tag 1: Best Selling / Based on Cart
        // B. Tag 2: Best Value / Based on Wishlist
        // C. Tag 3: Most Requested / Based on Viewed
        // D. Tag 4: Lowest Price / For You

        $suggestions = [];
        
        // Helper to find a candidate and remove it from candidate pool
        $extractCandidate = function ($filterFn, $sortFn = null) use (&$candidates) {
            $filtered = $candidates->filter($filterFn);
            if ($filtered->isEmpty()) {
                $filtered = $candidates;
            }
            if ($filtered->isEmpty()) {
                return null;
            }
            $selected = $sortFn ? $filtered->sortBy($sortFn)->first() : $filtered->first();
            if ($selected) {
                $candidates = $candidates->reject(fn($c) => $c->id === $selected->id);
            }
            return $selected;
        };

        // A. Card 1: Best Selling / Cart Affinity
        $p1 = $extractCandidate(
            fn($c) => in_array($c->category_id, $affinityCategoryIds) || in_array($c->sub_category_id, $affinitySubCategoryIds),
            fn($c) => -($c->sold ?? 0)
        );
        if ($p1) {
            $hasCartAffinity = count($cartProductIds) > 0 && in_array($p1->category_id, $affinityCategoryIds);
            $suggestions[] = $this->formatRecommendation(
                $p1,
                $hasCartAffinity ? 'Based on Cart' : ($p1->sold > 0 ? 'Best Selling' : 'Recommended'),
                $hasCartAffinity ? 'bg-teal-100 text-teal-800' : 'bg-yellow-100 text-yellow-800',
                $p1->sold > 0 ? number_format($p1->sold) . ' Sold' : 'New Arrival',
                'bg-green-100 text-green-700'
            );
        }

        // B. Card 2: Best Value / Wishlist Affinity
        $p2 = $extractCandidate(
            fn($c) => in_array($c->category_id, $affinityCategoryIds),
            fn($c) => -($c->rating ?? 0)
        );
        if ($p2) {
            $hasWishlistAffinity = count($wishlistProductIds) > 0 && in_array($p2->category_id, $affinityCategoryIds);
            $suggestions[] = $this->formatRecommendation(
                $p2,
                $hasWishlistAffinity ? 'Based on Wishlist' : ($p2->rating > 0 ? 'Top Rated' : 'Recommended'),
                $hasWishlistAffinity ? 'bg-pink-100 text-pink-800' : 'bg-yellow-100 text-yellow-800',
                $p2->rating > 0 ? number_format((float) $p2->rating, 1) . ' Rating' : 'Top Pick',
                'bg-green-100 text-green-700'
            );
        }

        // C. Card 3: Most Requested / Viewed Affinity
        $p3 = $extractCandidate(
            fn($c) => in_array($c->category_id, $affinityCategoryIds),
            fn($c) => -($c->stock ?? 0)
        );
        if ($p3) {
            $hasViewedAffinity = count($recentlyViewed) > 0 && in_array($p3->category_id, $affinityCategoryIds);
            $suggestions[] = $this->formatRecommendation(
                $p3,
                $hasViewedAffinity ? 'Recently Viewed' : 'In Stock',
                $hasViewedAffinity ? 'bg-teal-100 text-teal-800' : 'bg-pink-100 text-pink-800',
                'Ready to Ship',
                'bg-green-100 text-green-700'
            );
        }

        // D. Card 4: Lowest Price / Deal
        $p4 = $extractCandidate(
            fn($c) => true,
            fn($c) => $c->base_price
        );
        if ($p4) {
            $suggestions[] = $this->formatRecommendation(
                $p4,
                'Lowest Price',
                'bg-red-100 text-red-800',
                'Super Deal',
                'bg-green-100 text-green-700'
            );
        }

        return array_slice($suggestions, 0, 4);
    }

    private function formatRecommendation(Product $product, string $tag, string $tagColor, string $soldLabel, string $labelColor): array
    {
        return [
            'id'            => $product->id,
            'title'         => $product->title,
            'slug'          => $product->slug,
            'tag'           => $tag,
            'tagColor'      => $tagColor,
            'price'         => (float) $product->base_price,
            // Strike-through only when it really was higher.
            'originalPrice' => (float) $product->original_price > (float) $product->base_price ? (float) $product->original_price : null,
            'rating'        => $product->rating > 0 ? number_format((float) $product->rating, 1) : null, // real customer average only
            'image'         => $product->primary_image_url,
            'sold'          => $soldLabel,
            'label'         => $product->sold > 0 ? number_format($product->sold) . ' sold' : null,
            'labelColor'    => $labelColor
        ];
    }
}
