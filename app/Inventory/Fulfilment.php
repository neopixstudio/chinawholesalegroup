<?php

namespace App\Inventory;

use App\Accounting\Postings;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\StockMovement;
use App\Models\Warehouse;

/** Takes sold items out of stock, and puts them back when an order is cancelled or returned to origin. */
class Fulfilment
{
    public static function ship(OrderItem $item, Order $order): void
    {
        $stockItem = new StockItem($item->product_id, $item->product_variant_id);
        $item->unit_cost = $stockItem->cost();
        $item->saveQuietly();

        Stock::move(Warehouse::default(), $stockItem, -$item->quantity, 'sale', $order, $order->order_number, (float) $item->unit_cost);
        Postings::costOfSale($item, $order);
    }

    public static function restock(OrderItem $item, Order $order): void
    {
        // Return the goods to the warehouse they were sold from.
        $warehouseId = StockMovement::where('reference_type', $order->getMorphClass())->where('reference_id', $order->id)
            ->where('type', 'sale')->where('product_id', $item->product_id)
            ->where('product_variant_id', $item->product_variant_id)
            ->latest('id')->value('warehouse_id') ?? Warehouse::default()->id;

        $stockItem = new StockItem($item->product_id, $item->product_variant_id);
        Stock::move($warehouseId, $stockItem, $item->quantity, 'cancellation', $order, $order->order_number, (float) $item->unit_cost);
        Postings::costOfSale($item, $order, -1);
    }

    /** Returns what a since-deleted order still has out of stock, worked out from the stock ledger. */
    public static function restockMissingOrder(Order $order): int
    {
        $units = 0;
        $movements = StockMovement::where('reference_type', $order->getMorphClass())->where('reference_id', $order->getKey())->get();

        foreach ($movements->groupBy(fn ($m) => "{$m->warehouse_id}:{$m->product_id}:{$m->product_variant_id}") as $group) {
            $first = $group->first();
            $out = -(int) $group->sum('quantity');
            if ($out > 0 && $first->product) {
                Stock::move($first->warehouse_id, new StockItem($first->product_id, $first->product_variant_id), $out, 'cancellation', $order, $first->note, (float) $first->unit_cost);
                $units += $out;
            }
        }

        return $units;
    }
}
