<?php

namespace App\Support;

use App\Models\City;
use App\Models\Discount;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\Tax;
use App\Models\User;
use App\Models\WholesalePrice;
use App\Models\WholesalePricingRule;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Every price the storefront shows or charges. Unit prices come from, in
 * order: a running flash sale, else the regular price lowered by wholesale
 * tiers, pricing rules and the customer group discount. Order totals then
 * apply the store offer, a coupon, tax and the local delivery fee.
 */
class Pricing
{
    /** @return array{price: float, regular: float, source: string, flash_sale_id: ?int} */
    public static function unitPrice(Product $product, ?ProductVariant $variant, int $quantity = 1, ?User $user = null): array
    {
        $regular = (float) ($variant?->price ?? $product->base_price);

        // The sale price covers only units still left in the sale; a bigger quantity pays the regular price.
        if (($flash = self::flashSaleFor($product)) && self::flashUnitsLeft($flash) >= $quantity) {
            // The sale price is set for the product; variants get the same percentage off.
            $ratio = (float) $product->base_price > 0 ? (float) $flash->price / (float) $product->base_price : 1;
            $price = $variant ? $regular * $ratio : (float) $flash->price;

            return ['price' => round(min($price, $regular), 2), 'regular' => $regular, 'source' => 'flash', 'flash_sale_id' => $flash->flash_sale_id];
        }

        $price = $regular;
        $source = 'regular';
        $groupId = self::wholesaleEnabled() ? $user?->customer_group_id : null;

        if ($groupId) {
            $tier = WholesalePrice::where('product_id', $product->id)
                ->where('min_quantity', '<=', $quantity)
                ->where(fn ($q) => $q->whereNull('customer_group_id')->orWhere('customer_group_id', $groupId))
                ->min('price');
            if ($tier !== null && (float) $tier < $price) {
                $price = (float) $tier;
                $source = 'wholesale';
            }
        }

        if ($rule = self::pricingRule($product, $quantity, $groupId)) {
            $price = $rule->discount_type === 'percent'
                ? $price * (1 - (float) $rule->discount_value / 100)
                : $price - (float) $rule->discount_value;
            $source = 'rule';
        }

        if ($groupId && ($groupDiscount = (float) $user->customerGroup?->discount_percent) > 0 && $user->customerGroup->is_active) {
            $price *= 1 - $groupDiscount / 100;
            $source = $source === 'regular' ? 'group' : $source;
        }

        return ['price' => round(max($price, 0), 2), 'regular' => $regular, 'source' => $source, 'flash_sale_id' => null];
    }

    /**
     * The running flash sale line for a product, if any stock is left at the
     * sale price (a quantity of 0 means unlimited).
     *
     * @return ?object{flash_sale_id: int, name: string, price: string, quantity: int, sold: int, ends_at: string}
     */
    public static function flashSaleFor(Product $product): ?object
    {
        return DB::table('flash_sale_product')
            ->join('flash_sales', 'flash_sales.id', '=', 'flash_sale_product.flash_sale_id')
            ->where('flash_sale_product.product_id', $product->id)
            ->where('flash_sales.is_active', true)
            ->where('flash_sales.starts_at', '<=', now())
            ->where('flash_sales.ends_at', '>', now())
            ->where(fn ($q) => $q->where('flash_sale_product.quantity', 0)->orWhereColumn('flash_sale_product.sold', '<', 'flash_sale_product.quantity'))
            ->orderBy('flash_sales.ends_at')
            ->first(['flash_sales.id as flash_sale_id', 'flash_sales.name', 'flash_sale_product.price', 'flash_sale_product.quantity', 'flash_sale_product.sold', 'flash_sales.ends_at']);
    }

    /**
     * Units left at the sale price (PHP_INT_MAX when the sale has no limit).
     *
     * @param  object{quantity: int, sold: int}  $flash
     */
    public static function flashUnitsLeft(object $flash): int
    {
        return (int) $flash->quantity === 0 ? PHP_INT_MAX : max(0, (int) $flash->quantity - (int) $flash->sold);
    }

    /**
     * Counts units sold at a flash price, unless that would pass the sale's
     * limit (checked in the same statement, so two checkouts can't both take
     * the last units). Returns false when there aren't enough left.
     */
    public static function claimFlashUnits(int $flashSaleId, int $productId, int $quantity): bool
    {
        return DB::table('flash_sale_product')
            ->where('flash_sale_id', $flashSaleId)
            ->where('product_id', $productId)
            ->where(fn ($q) => $q->where('quantity', 0)->orWhereRaw('sold + ? <= quantity', [$quantity]))
            ->increment('sold', $quantity) > 0;
    }

    /**
     * Claims the units of a priced line sold at a flash price. False when the sale ran out.
     *
     * @param  array<string, mixed>  $line
     */
    public static function claimFlashPrice(array $line): bool
    {
        if ($line['price_source'] !== 'flash') {
            return true;
        }

        $flash = self::flashSaleFor(Product::find($line['product_id']));

        return $flash && self::claimFlashUnits($flash->flash_sale_id, $line['product_id'], (int) $line['quantity']);
    }

    /** Wholesale price tiers for a product page, cheapest per quantity. */
    public static function wholesaleTiers(Product $product, ?User $user): Collection
    {
        if (! self::wholesaleEnabled()) {
            return collect();
        }

        return WholesalePrice::where('product_id', $product->id)
            ->where(fn ($q) => $q->whereNull('customer_group_id')->when($user?->customer_group_id, fn ($q, $id) => $q->orWhere('customer_group_id', $id)))
            ->orderBy('min_quantity')->get()
            ->groupBy('min_quantity')->map(fn ($tiers) => $tiers->sortBy('price')->first())->values();
    }

    /**
     * Totals for a set of priced cart lines (each with 'subtotal' and 'price_source').
     * Staff entering an order can leave out the store offer, take off an extra
     * discount and set the delivery charge, which otherwise follows the city.
     * With $pointsFrom, that customer's points pay as much as the store rules allow.
     *
     * @return array<string, mixed>
     */
    public static function summary(
        array $lines,
        ?Discount $coupon = null,
        ?City $city = null,
        bool $withOffer = true,
        float $manualDiscount = 0,
        ?float $deliveryFee = null,
        ?User $pointsFrom = null,
    ): array
    {
        $lines = collect($lines);
        $productTotal = round($lines->sum('subtotal'), 2);

        // Flash-sale lines are already discounted, so the store offer skips them.
        $offerPercent = $withOffer ? StoreSettings::offerPercent() : 0.0;
        $offerBase = $lines->where('price_source', '!=', 'flash')->sum('subtotal');
        $offerDiscount = round($offerBase * $offerPercent / 100, 2);

        $afterOffer = $productTotal - $offerDiscount;
        $couponDiscount = 0.0;
        $freeShipping = false;
        if ($coupon) {
            match ($coupon->discount_type) {
                'percent' => $couponDiscount = round($afterOffer * (float) $coupon->value / 100, 2),
                'fixed' => $couponDiscount = round(min((float) $coupon->value, $afterOffer), 2),
                'free_shipping' => $freeShipping = true,
            };
        }

        $points = LoyaltyPoints::redeemable($pointsFrom, $afterOffer - $couponDiscount - $manualDiscount);
        $taxable = round($afterOffer - $couponDiscount - $manualDiscount - $points['discount'], 2);
        $tax = Tax::current();
        $taxIncluded = StoreSettings::get('prices_include_tax') === '1';
        $taxTotal = $tax ? round($taxIncluded
            ? $taxable * (float) $tax->percentage / (100 + (float) $tax->percentage)
            : $taxable * (float) $tax->percentage / 100, 2) : 0.0;

        $deliveryFee ??= $city && ! $freeShipping ? (float) $city->shipping_fee : 0.0;
        $final = round($taxable + ($taxIncluded ? 0 : $taxTotal) + $deliveryFee, 2);
        $payNow = round($final * StoreSettings::advancePercent() / 100, 2);

        return [
            'product_total' => $productTotal,
            'offer_percent' => $offerPercent,
            'offer_discount' => $offerDiscount,
            // Kept for the cart page, which shows one discount line.
            'discount' => round($offerDiscount + $couponDiscount + $manualDiscount + $points['discount'], 2),
            'coupon_code' => $coupon?->code,
            'coupon_discount' => $couponDiscount,
            'points_used' => $points['points'],
            'points_discount' => $points['discount'],
            'manual_discount' => $manualDiscount,
            'free_shipping' => $freeShipping,
            'tax_name' => $tax?->name,
            'tax_percent' => $tax ? (float) $tax->percentage : 0,
            'tax_total' => $taxTotal,
            'tax_included' => $taxIncluded,
            'delivery_fee' => $deliveryFee,
            'final_price' => $final,
            'advance_percent' => StoreSettings::advancePercent(),
            'pay_now' => $payNow,
            'pay_on_delivery' => round($final - $payNow, 2),
            'item_count' => (int) $lines->sum('quantity'),
        ];
    }

    /** Looks up an active coupon, or explains why it can't be used. */
    public static function coupon(string $code, float $orderAmount, ?User $user = null): Discount
    {
        $coupon = Discount::whereRaw('LOWER(code) = ?', [strtolower(trim($code))])->first();

        $error = match (true) {
            ! $coupon => 'This coupon code does not exist.',
            $coupon->status === 'inactive' => 'This coupon is not active.',
            $coupon->status === 'upcoming' => 'This coupon is not valid yet.',
            $coupon->status === 'expired' => 'This coupon has expired.',
            $coupon->status === 'used_up' => 'This coupon has been fully used.',
            $coupon->per_customer_limit && $coupon->usesBy($user) >= $coupon->per_customer_limit => 'You have already used this coupon.',
            $coupon->min_order_amount && $orderAmount < (float) $coupon->min_order_amount => 'This coupon needs an order of at least ৳' . number_format((float) $coupon->min_order_amount) . '.',
            default => null,
        };

        if ($error) {
            throw ValidationException::withMessages(['coupon' => $error]);
        }

        return $coupon;
    }

    private static function wholesaleEnabled(): bool
    {
        return Setting::get('wholesale_enabled', '1') === '1';
    }

    private static function pricingRule(Product $product, int $quantity, ?int $groupId): ?WholesalePricingRule
    {
        return WholesalePricingRule::where('is_active', true)
            ->where('min_quantity', '<=', $quantity)
            ->where(fn ($q) => $q->whereNull('customer_group_id')->when($groupId, fn ($q) => $q->orWhere('customer_group_id', $groupId)))
            ->where(fn ($q) => $q->whereNull('category_id')->orWhere('category_id', $product->category_id))
            ->where(fn ($q) => $q->whereNull('product_id')->orWhere('product_id', $product->id))
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()))
            ->orderByDesc('priority')->first();
    }
}
