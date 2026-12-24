<?php

namespace App\Inventory;

use App\Accounting\Ledger;
use App\Accounting\Postings;
use App\Models\Account;
use App\Models\JournalEntry;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockAdjustment;
use App\Models\StockMovement;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Goods sold before their cost was entered have no cost of sale in the books,
 * which overstates profit, and so does stock lost without a known cost. Once the
 * cost is known, this posts what was missed.
 */
class Costing
{
    /** Costs the product, or each of its variants. Returns how many order lines were costed. */
    public static function catchUpProduct(Product $product): int
    {
        $variants = $product->variants()->pluck('id');

        return $variants->isEmpty()
            ? self::catchUp(new StockItem($product->id))
            : $variants->sum(fn ($id) => self::catchUp(new StockItem($product->id, $id)));
    }

    public static function catchUp(StockItem $item): int
    {
        $cost = $item->cost();
        if ($cost <= 0) {
            return 0;
        }

        return DB::transaction(function () use ($item, $cost) {
            self::writeOffLosses($item, $cost);

            // Stock that came in without a value has to be in Inventory before its sale can leave it.
            $unvalued = self::uncosted(self::forItem(StockMovement::query(), $item)->whereIn('type', ['opening', 'adjustment']));
            StockValuation::post($item, (int) (clone $unvalued)->sum('quantity'), 'opening');
            $unvalued->update(['unit_cost' => $cost]);

            $lines = self::uncostedSales()->where('product_id', $item->productId)->where('product_variant_id', $item->variantId)->with('order')->get();
            foreach ($lines as $line) {
                $line->unit_cost = $cost;
                $line->saveQuietly();
                self::uncosted(self::forItem(StockMovement::query(), $item)->where('type', 'sale')
                    ->where('reference_type', $line->order->getMorphClass())->where('reference_id', $line->order_id))
                    ->update(['unit_cost' => $cost]);

                // Dated like the sale, so profit is right for the period it was made in.
                Postings::costOfSale($line, $line->order, 1, $line->order->created_at->toDateString());
            }

            return $lines->count();
        });
    }

    /** Stock damaged, lost or expired while its cost was unknown: a loss, dated when it happened. */
    private static function writeOffLosses(StockItem $item, float $cost): void
    {
        $type = (new StockAdjustment)->getMorphClass();
        $movements = self::uncosted(self::forItem(StockMovement::query(), $item)->where('type', 'adjustment'))
            ->where('reference_type', $type)
            ->whereIn('reference_id', StockAdjustment::whereIn('reason', StockAdjustment::LOSSES)->select('id'))
            ->get();

        foreach ($movements as $movement) {
            $adjustment = StockAdjustment::find($movement->reference_id);
            $value = round(abs($movement->quantity) * $cost, 2);
            Ledger::post('stock_adjustment', $adjustment->entryDescription() . ', ' . StockItem::label($item->key()), [
                [Account::WRITE_OFFS, $value, 0],
                [Account::INVENTORY, 0, $value],
            ], $adjustment, $adjustment->date);
            $adjustment->update(['value' => round((float) $adjustment->value - $value, 2)]);
            $movement->update(['unit_cost' => $cost]);
        }
    }

    /**
     * Losses that were costed before writeOffLosses existed: they were taken out of the owner's
     * opening stock instead of being written off. Each has the amount still missing from write-offs.
     *
     * @return Collection<int, array{adjustment: StockAdjustment, amount: float}>
     */
    public static function misplacedLosses(): Collection
    {
        return StockAdjustment::whereIn('reason', StockAdjustment::LOSSES)->with(['movements', 'entries.lines'])->oldest('date')->oldest('id')->get()
            ->map(function (StockAdjustment $adjustment) {
                $lost = -$adjustment->movements->sum(fn ($movement) => $movement->quantity * (float) $movement->unit_cost);
                $lines = $adjustment->entries->flatMap->lines->where('account_id', Account::idFor(Account::WRITE_OFFS));

                return ['adjustment' => $adjustment, 'amount' => round($lost - $lines->sum('debit') + $lines->sum('credit'), 2)];
            })
            ->filter(fn ($loss) => $loss['amount'] >= 0.01)->values();
    }

    public static function moveToWriteOffs(StockAdjustment $adjustment, float $amount): void
    {
        DB::transaction(function () use ($adjustment, $amount) {
            Ledger::post('stock_adjustment', $adjustment->entryDescription() . ", moved from owner's equity to write-offs", [
                [Account::WRITE_OFFS, $amount, 0],
                [Account::OWNER_EQUITY, 0, $amount],
            ], $adjustment, $adjustment->date);
            $adjustment->update(['value' => round((float) $adjustment->value - $amount, 2)]);
        });
    }

    /** Lines of live orders whose sale is in the books but whose cost is not. */
    public static function uncostedSales()
    {
        return self::uncosted(OrderItem::query())
            ->whereHas('order', fn ($q) => $q->whereNotIn('status', Order::VOID)->whereIn('id', JournalEntry::query()
                ->where('source', 'sale')->where('reference_type', (new Order)->getMorphClass())->select('reference_id')));
    }

    /** Limits a product query to those with a stock item that has no cost: the product itself, or any variant. */
    public static function whereProductMissing($query)
    {
        return $query->where(fn ($q) => $q
            ->where(fn ($q) => $q->whereDoesntHave('variants')->where('products.cost_price', '<=', 0))
            ->orWhereHas('variants', fn ($q) => self::variantMissing($q)));
    }

    /** Active stock items without a cost, counting each variant separately. */
    public static function missingCount(): int
    {
        return Product::where('is_active', true)->whereDoesntHave('variants')->where('cost_price', '<=', 0)->count()
            + self::variantMissing(ProductVariant::query()
                ->whereHas('product', fn ($q) => $q->where('is_active', true)))->count();
    }

    /** A variant without its own cost uses the product's. */
    private static function variantMissing($query)
    {
        return $query->where(fn ($q) => $q->where('product_variants.cost_price', '<=', 0)
            ->orWhere(fn ($q) => $q->whereNull('product_variants.cost_price')
                ->whereHas('product', fn ($q) => $q->where('cost_price', '<=', 0))));
    }

    private static function forItem($query, StockItem $item)
    {
        return $query->where('product_id', $item->productId)->where('product_variant_id', $item->variantId);
    }

    private static function uncosted($query)
    {
        return $query->where(fn ($q) => $q->whereNull('unit_cost')->orWhere('unit_cost', '<=', 0));
    }
}
