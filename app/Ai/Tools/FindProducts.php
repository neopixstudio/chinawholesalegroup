<?php

namespace App\Ai\Tools;

use App\Models\Product;
use App\Models\User;
use App\Support\Chatbot\PublicProducts;
use App\Support\Chatbot\SearchWords;
use App\Support\Money;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;

/** Searches the products a visitor can buy (read-only). */
class FindProducts implements Tool
{
    private const RESULTS = 10;

    private const SORTS = ['relevance', 'popular', 'newest', 'price_low', 'price_high', 'rating'];

    public function __construct(private ?User $customer = null) {}

    public function description(): string
    {
        return 'Find products of the shop. All filters are optional: with none it lists the best sellers. Returns one line per product with price, stock and link (at most '.self::RESULTS.').';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->description('What to look for, a few English words, e.g. "wireless headphones"'),
            'category' => $schema->string()->description('Category or sub-category name from the category list'),
            'min_price' => $schema->number()->description('Lowest price per unit'),
            'max_price' => $schema->number()->description('Highest price per unit'),
            'on_sale' => $schema->boolean()->description('true: only products in a running flash sale'),
            'in_stock' => $schema->boolean()->description('true: only products in stock'),
            'sort' => $schema->string()->enum(self::SORTS)->description('Default: relevance, or popular without a query'),
        ];
    }

    public function handle(Request $request): string
    {
        $words = SearchWords::from((string) ($request['query'] ?? ''));
        $base = $this->filtered($request);

        $matches = $base->clone();
        foreach ($words as $word) {
            $matches->where(fn ($q) => $this->matching($q, $word));
        }
        $total = $matches->count();
        $note = '';

        // Nothing has every word: the products with the most of them in their name
        if ($total === 0 && count($words) > 1) {
            $matches = $base->clone()->where(function ($q) use ($words) {
                foreach ($words as $word) {
                    $q->orWhere('title', 'like', "%{$word}%");
                }
            });
            $total = $matches->count();
            $note = "No product matches every word. Closest by name:\n";
        }
        if ($total === 0) {
            return 'No products match. Try other or fewer words, or without filters. All products: '.route('products');
        }

        $lines = $this->sorted($matches, $words, (string) ($request['sort'] ?? ''))->with('variants')->limit(self::RESULTS)->get()
            ->map(fn (Product $product) => PublicProducts::line($product, $this->customer));

        return $note.$lines->implode("\n").($total > self::RESULTS
            ? "\n(".self::RESULTS." of {$total}. All: ".route('products', $words ? ['search' => $request['query']] : []).')' : '');
    }

    /** @return Builder<Product> */
    private function filtered(Request $request): Builder
    {
        $category = trim((string) ($request['category'] ?? ''));
        // Asked in the currency the visitor sees; stored in the shop's own
        $price = fn (string $key) => is_numeric($request[$key] ?? null) ? (float) $request[$key] * Money::display()['rate'] : null;

        return PublicProducts::query()
            ->when($category !== '', fn ($q) => $q->where(fn ($q) => $q
                ->whereHas('category', fn ($q) => $q->where('name', 'like', "%{$category}%")->orWhere('slug', $category))
                ->orWhereHas('subCategory', fn ($q) => $q->where('name', 'like', "%{$category}%")->orWhere('slug', $category))))
            ->when($price('min_price') !== null, fn ($q) => $q->where('base_price', '>=', $price('min_price')))
            ->when($price('max_price') !== null, fn ($q) => $q->where('base_price', '<=', $price('max_price')))
            ->when(filter_var($request['in_stock'] ?? false, FILTER_VALIDATE_BOOLEAN), fn ($q) => $q->where(fn ($q) => $q
                ->where(fn ($q) => $q->whereDoesntHave('variants')->where('stock', '>', 0))
                ->orWhereHas('variants', fn ($q) => $q->where('stock', '>', 0))))
            ->when(filter_var($request['on_sale'] ?? false, FILTER_VALIDATE_BOOLEAN), fn ($q) => $q->whereIn('id', fn ($q) => $q
                ->select('flash_sale_product.product_id')->from('flash_sale_product')
                ->join('flash_sales', 'flash_sales.id', '=', 'flash_sale_product.flash_sale_id')
                ->where('flash_sales.is_active', true)->where('flash_sales.starts_at', '<=', now())->where('flash_sales.ends_at', '>', now())));
    }

    /** @param  Builder<Product>  $query */
    private function matching(Builder $query, string $word): void
    {
        $like = "%{$word}%";
        $query->where('title', 'like', $like)->orWhere('short_description', 'like', $like);
        foreach (['category', 'subCategory', 'brand', 'tags'] as $relation) {
            $query->orWhereHas($relation, fn ($q) => $q->where('name', 'like', $like));
        }
    }

    /**
     * @param  Builder<Product>  $query
     * @param  list<string>  $words
     * @return Builder<Product>
     */
    private function sorted(Builder $query, array $words, string $sort): Builder
    {
        match ($sort) {
            'newest' => $query->latest(),
            'price_low' => $query->orderBy('base_price'),
            'price_high' => $query->orderByDesc('base_price'),
            'rating' => $query->orderByDesc('rating'),
            'popular' => null,
            default => $words && $query->orderByRaw(
                implode(' + ', array_fill(0, count($words), '(CASE WHEN title LIKE ? THEN 1 ELSE 0 END)')).' DESC',
                array_map(fn ($word) => "%{$word}%", $words),
            ),
        };

        return $query->orderByDesc('sold')->orderByDesc('id');
    }
}
