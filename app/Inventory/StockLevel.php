<?php

namespace App\Inventory;

use App\Http\Controllers\Admin\DashboardController;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Collection;

/** What counts as low and out of stock, for counters and for filtered lists alike. */
class StockLevel
{
    public const LOW = 'low_stock';

    public const OUT = 'out_of_stock';

    public const FILTERS = [self::LOW => 'Low stock', self::OUT => 'Out of stock'];

    public static function of(int $stock): string
    {
        return $stock <= 0 ? self::OUT : ($stock <= DashboardController::LOW_STOCK ? self::LOW : 'in_stock');
    }

    /** Limits a product or variant query to one stock level. */
    public static function where($query, string $level)
    {
        return $level === self::OUT
            ? $query->where('stock', '<=', 0)
            : $query->where('stock', '>', 0)->where('stock', '<=', DashboardController::LOW_STOCK);
    }

    /** Products with a stock item at this level: their own stock, or that of any variant. */
    public static function whereProduct($query, string $level)
    {
        return $query->where(fn ($q) => $q
            ->where(fn ($q) => self::where($q->whereDoesntHave('variants'), $level))
            ->orWhereHas('variants', fn ($q) => self::where($q, $level)));
    }

    /** Products whose stock in total (all variants together, when there are any) is at this level. */
    public static function whereProductTotal($query, string $level)
    {
        $total = 'COALESCE((SELECT SUM(product_variants.stock) FROM product_variants WHERE product_variants.product_id = products.id), products.stock)';

        return match ($level) {
            self::OUT => $query->whereRaw("{$total} <= 0"),
            self::LOW => $query->whereRaw("{$total} BETWEEN 1 AND ?", [DashboardController::LOW_STOCK]),
            default => $query->whereRaw("{$total} > ?", [DashboardController::LOW_STOCK]),
        };
    }

    /** Active stock items at this level, counting each variant separately. */
    public static function count(string $level): int
    {
        return self::products($level)->count() + self::variants($level)->count();
    }

    /** The most recently changed active stock items at this level. */
    public static function latest(string $level, int $limit): Collection
    {
        $products = self::products($level)->latest('updated_at')->limit($limit)->get(['id', 'title', 'stock', 'updated_at'])
            ->map(fn ($product) => [
                'key' => "{$product->id}:0", 'name' => $product->title, 'stock' => (int) $product->stock, 'updated_at' => $product->updated_at,
            ]);

        $variants = self::variants($level)->with('product:id,title')->latest('updated_at')->limit($limit)->get()
            ->map(fn ($variant) => [
                'key' => "{$variant->product_id}:{$variant->id}", 'name' => "{$variant->product->title} ({$variant->name})",
                'stock' => (int) $variant->stock, 'updated_at' => $variant->updated_at,
            ]);

        return $products->toBase()->concat($variants)->sortByDesc('updated_at')->take($limit)->values();
    }

    /** Active products sold without variants. */
    private static function products(string $level)
    {
        return self::where(Product::where('is_active', true)->whereDoesntHave('variants'), $level);
    }

    private static function variants(string $level)
    {
        return self::where(ProductVariant::whereHas('product', fn ($q) => $q->where('is_active', true)), $level);
    }
}
