<?php

namespace App\Reports;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Collection;

/** What each product sold, cost and earned in a period. Shared, so the product and category reports agree. */
class ProductProfit
{
    /** The cost when it was sold, as in the books; for sales made before a cost was entered, the cost price now. */
    private const UNIT_COST = 'COALESCE(NULLIF(order_items.unit_cost, 0), product_variants.cost_price, products.cost_price, 0)';

    /** The line's share of what the order earned: after discounts, and without VAT that is owed to the government. */
    private const NET = 'CASE WHEN orders.subtotal > 0
        THEN order_items.subtotal * 1.0 * (orders.subtotal - orders.offer_discount - orders.coupon_discount - orders.manual_discount - orders.points_discount - CASE WHEN orders.tax_included = 1 THEN orders.tax_total ELSE 0 END) / orders.subtotal
        ELSE order_items.subtotal END';

    /**
     * Products that sold, keyed by ID. Cost, profit and margin are null when any
     * unit sold has no known cost: guessing would overstate the profit.
     */
    public static function sales(ReportContext $context): Collection
    {
        return OrderItem::query()
            ->whereHas('order', fn ($q) => $q->whereBetween('created_at', $context->range())->whereNotIn('status', Order::VOID))
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->leftJoin('products', 'products.id', '=', 'order_items.product_id')
            ->leftJoin('product_variants', 'product_variants.id', '=', 'order_items.product_variant_id')
            ->selectRaw('order_items.product_id, products.category_id, SUM(order_items.quantity) as units, SUM(order_items.subtotal) as revenue, COUNT(DISTINCT order_items.order_id) as orders')
            ->selectRaw('SUM(' . self::NET . ') as net, SUM(order_items.quantity * ' . self::UNIT_COST . ') as cost')
            ->selectRaw('SUM(CASE WHEN ' . self::UNIT_COST . ' > 0 THEN 0 ELSE order_items.quantity END) as uncosted')
            ->groupBy('order_items.product_id', 'products.category_id')
            ->toBase()->get()
            ->mapWithKeys(function ($row) {
                $net = round((float) $row->net, 2);
                $cost = $row->uncosted > 0 ? null : round((float) $row->cost, 2);
                $profit = $cost === null ? null : round($net - $cost, 2);

                return [$row->product_id => [
                    'category_id' => $row->category_id,
                    'units' => (int) $row->units,
                    'orders' => (int) $row->orders,
                    'revenue' => (float) $row->revenue,
                    'net' => $net,
                    'cost' => $cost,
                    'profit' => $profit,
                    'margin' => self::margin($profit, $net),
                ]];
            });
    }

    /**
     * Profit and margin over several products, leaving out those without a known
     * cost and counting them. Unknown (null), not zero, when none of them has one.
     */
    public static function total(Collection $sales): array
    {
        $costed = $sales->whereNotNull('profit');
        $profit = $sales->isNotEmpty() && $costed->isEmpty() ? null : round((float) $costed->sum('profit'), 2);

        return [
            'profit' => $profit,
            'margin' => self::margin($profit, (float) $costed->sum('net')),
            'uncosted' => $sales->count() - $costed->count(),
        ];
    }

    private static function margin(?float $profit, float $net): ?float
    {
        return $profit !== null && $net > 0 ? round($profit / $net * 100, 1) : null;
    }
}
