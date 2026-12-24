<?php

namespace App\Inventory;

use App\Models\Product;
use App\Models\ProductVariant;

/**
 * Something that is stocked: a product without variants, or one variant.
 * Forms refer to it by key, "{product_id}:{variant_id or 0}".
 */
final class StockItem
{
    public function __construct(public readonly int $productId, public readonly ?int $variantId = null) {}

    public static function fromKey(string $key): self
    {
        [$product, $variant] = array_map('intval', explode(':', $key) + [1 => 0]);

        return new self($product, $variant ?: null);
    }

    public function key(): string
    {
        return $this->productId . ':' . ($this->variantId ?? 0);
    }

    /** Current unit cost: the variant's own cost, else the product's. */
    public function cost(): float
    {
        if ($this->variantId) {
            $variantCost = ProductVariant::whereKey($this->variantId)->value('cost_price');
            if ($variantCost !== null) {
                return (float) $variantCost;
            }
        }

        return (float) Product::withTrashed()->whereKey($this->productId)->value('cost_price');
    }

    /** Total stock across all warehouses (cached on the product or variant). */
    public function totalStock(): int
    {
        return $this->variantId
            ? (int) ProductVariant::whereKey($this->variantId)->value('stock')
            : (int) Product::withTrashed()->whereKey($this->productId)->value('stock');
    }

    /** Every stockable item as key => label, for select fields. */
    public static function options(): array
    {
        $options = [];
        foreach (Product::with('variants:id,product_id,name,sku')->orderBy('title')->get(['id', 'title']) as $product) {
            if ($product->variants->isEmpty()) {
                $options[$product->id . ':0'] = $product->title;
            }
            foreach ($product->variants as $variant) {
                $options[$product->id . ':' . $variant->id] = "{$product->title} — {$variant->name}" . ($variant->sku ? " ({$variant->sku})" : '');
            }
        }

        return $options;
    }

    public static function label(string $key): string
    {
        $item = self::fromKey($key);
        $title = Product::withTrashed()->whereKey($item->productId)->value('title') ?? 'Deleted product';

        return $item->variantId ? $title . ' — ' . (ProductVariant::whereKey($item->variantId)->value('name') ?? 'deleted variant') : $title;
    }
}
