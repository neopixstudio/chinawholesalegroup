<?php

namespace App\Inventory;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The only place stock levels change. Each move updates the warehouse
 * quantity, the cached total on the product or variant, and writes a line
 * to the stock movement ledger.
 */
class Stock
{
    public const TYPES = [
        'opening' => 'Opening balance', 'purchase' => 'Purchase', 'sale' => 'Sale', 'cancellation' => 'Cancelled or returned sale',
        'adjustment' => 'Adjustment', 'transfer_out' => 'Transfer out', 'transfer_in' => 'Transfer in',
    ];

    public static function move(
        Warehouse|int $warehouse,
        StockItem $item,
        int $quantity,
        string $type,
        ?Model $reference = null,
        ?string $note = null,
        ?float $unitCost = null,
    ): ?StockMovement {
        if ($quantity === 0) {
            return null;
        }
        $warehouseId = $warehouse instanceof Warehouse ? $warehouse->id : $warehouse;

        return DB::transaction(function () use ($warehouseId, $item, $quantity, $type, $reference, $note, $unitCost) {
            $row = self::row($warehouseId, $item, lock: true);
            $row->quantity += $quantity;
            $row->save();

            if ($item->variantId) {
                ProductVariant::whereKey($item->variantId)->increment('stock', $quantity);
            } else {
                Product::withTrashed()->whereKey($item->productId)->increment('stock', $quantity);
            }

            return StockMovement::create([
                'warehouse_id' => $warehouseId,
                'product_id' => $item->productId,
                'product_variant_id' => $item->variantId,
                'type' => $type,
                'quantity' => $quantity,
                'balance_after' => $row->quantity,
                'unit_cost' => $unitCost ?? $item->cost(),
                'reference_type' => $reference?->getMorphClass(),
                'reference_id' => $reference?->getKey(),
                'note' => $note,
            ]);
        });
    }

    public static function available(Warehouse|int $warehouse, StockItem $item): int
    {
        return self::row($warehouse instanceof Warehouse ? $warehouse->id : $warehouse, $item)->quantity;
    }

    /**
     * Rejects lines that would take a warehouse below zero.
     *
     * @param  array<int, array{item: string, quantity: int}>  $lines  negative quantities remove stock
     */
    public static function ensureAvailable(Warehouse|int $warehouse, array $lines, string $field = 'items'): void
    {
        $needed = [];
        foreach ($lines as $line) {
            if ((int) $line['quantity'] < 0) {
                $needed[$line['item']] = ($needed[$line['item']] ?? 0) - (int) $line['quantity'];
            }
        }

        $errors = [];
        foreach ($needed as $key => $quantity) {
            $available = self::available($warehouse, StockItem::fromKey($key));
            if ($available < $quantity) {
                $errors[$field][] = StockItem::label($key) . ": only {$available} in stock, {$quantity} needed.";
            }
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }

    /** Raises the moving-average cost when stock is bought in at $unitCost. */
    public static function averageCost(StockItem $item, int $quantity, float $unitCost): void
    {
        $onHand = max($item->totalStock(), 0);
        // No cost yet means unknown, not free: averaging it in would understate the cost.
        $cost = $item->cost() > 0 && $onHand + $quantity > 0 ? ($onHand * $item->cost() + $quantity * $unitCost) / ($onHand + $quantity) : $unitCost;

        if ($item->variantId) {
            ProductVariant::whereKey($item->variantId)->update(['cost_price' => round($cost, 2)]);
        } else {
            Product::withTrashed()->whereKey($item->productId)->update(['cost_price' => round($cost, 2)]);
        }

        Costing::catchUp($item);
    }

    public static function row(int $warehouseId, StockItem $item, bool $lock = false): WarehouseStock
    {
        $query = WarehouseStock::where('warehouse_id', $warehouseId)
            ->where('product_id', $item->productId)
            ->where(fn ($q) => $item->variantId ? $q->where('product_variant_id', $item->variantId) : $q->whereNull('product_variant_id'));

        return ($lock ? $query->lockForUpdate() : $query)->first()
            ?? WarehouseStock::create([
                'warehouse_id' => $warehouseId, 'product_id' => $item->productId, 'product_variant_id' => $item->variantId, 'quantity' => 0,
            ]);
    }
}
