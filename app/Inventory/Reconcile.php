<?php

namespace App\Inventory;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Warehouse;
use App\Models\WarehouseStock;

/**
 * Stock written straight onto products (for example by seeders) bypasses the
 * warehouses. This books the difference as opening stock in the default
 * warehouse, so warehouse totals match product stock again.
 */
class Reconcile
{
    /** @return int how many items were corrected */
    public static function openingBalances(): int
    {
        $fixed = 0;
        $warehouse = Warehouse::default();

        $items = Product::withTrashed()->doesntHave('variants')->get(['id', 'stock'])->map(fn ($p) => [new StockItem($p->id), (int) $p->stock])
            ->concat(ProductVariant::get(['id', 'product_id', 'stock'])->map(fn ($v) => [new StockItem($v->product_id, $v->id), (int) $v->stock]));

        foreach ($items as [$item, $cached]) {
            $inWarehouses = (int) WarehouseStock::where('product_id', $item->productId)
                ->where(fn ($q) => $item->variantId ? $q->where('product_variant_id', $item->variantId) : $q->whereNull('product_variant_id'))
                ->sum('quantity');
            $difference = $cached - $inWarehouses;

            if ($difference !== 0) {
                // The cached total already includes this stock, so only the warehouse side moves.
                Stock::move($warehouse, $item, $difference, 'opening', null, 'Opening balance');
                $item->variantId
                    ? ProductVariant::whereKey($item->variantId)->decrement('stock', $difference)
                    : Product::withTrashed()->whereKey($item->productId)->decrement('stock', $difference);
                StockValuation::post($item, $difference, 'opening');
                $fixed++;
            }
        }

        return $fixed;
    }
}
