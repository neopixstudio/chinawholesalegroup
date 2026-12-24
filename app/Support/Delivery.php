<?php

namespace App\Support;

use App\Models\Product;
use App\Models\Setting;
use App\Models\WarehouseStock;

/**
 * How a product reaches the customer. Stock held in an active warehouse in the
 * store's own country (Company settings → Country) is delivered locally, so the
 * customer gets no air/sea choice. Anything else ships from overseas by air or sea.
 * Each product can override the shop-wide delivery times.
 */
class Delivery
{
    public const LOCAL = 'local';

    public const FREIGHT = ['air', 'sea'];

    /** Worked out once per loaded product, so a page asking several times runs one query. */
    private static ?\WeakMap $local = null;

    public static function isLocal(Product $product): bool
    {
        self::$local ??= new \WeakMap;

        return self::$local[$product] ??= self::hasLocalStock($product->id);
    }

    /**
     * The delivery choices for the product page and cart, keyed by method:
     * ['local' => ...] for local stock, otherwise ['air' => ..., 'sea' => ...].
     */
    public static function options(Product $product): array
    {
        if (self::isLocal($product)) {
            return [self::LOCAL => [
                'icon' => 'Truck',
                'label' => 'Local delivery',
                'rate' => '',
                'time' => (string) $product->local_delivery_time,
            ]];
        }

        $options = StoreSettings::shippingOptions();
        foreach (self::FREIGHT as $method) {
            if (filled($product->{"{$method}_delivery_time"})) {
                $options[$method]['time'] = $product->{"{$method}_delivery_time"};
            }
        }

        return $options;
    }

    /** The method an order line uses: local for local stock, else the customer's air/sea choice (air by default). */
    public static function method(Product $product, ?string $requested): string
    {
        if (self::isLocal($product)) {
            return self::LOCAL;
        }

        return in_array($requested, self::FREIGHT, true) ? $requested : 'air';
    }

    private static function hasLocalStock(int $productId): bool
    {
        $country = trim((string) Setting::get('company_country', ''));
        if ($country === '') {
            return false;
        }

        return WarehouseStock::where('product_id', $productId)
            ->where('quantity', '>', 0)
            ->whereHas('warehouse', fn ($warehouse) => $warehouse->where('is_active', true)
                ->whereHas('country', fn ($query) => $query->where('name', $country)))
            ->exists();
    }
}
