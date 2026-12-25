<?php

namespace App\Support\Chatbot;

use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Support\Delivery;
use App\Support\Money;
use App\Support\Pricing;
use App\Support\StoreSettings;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * Products as the chat assistant may describe them: only those a visitor can open, and only what their page shows.
 * Prices are the visitor's own (flash sale, customer group, chosen currency). Never cost prices or supplier links.
 */
class PublicProducts
{
    /** @return Builder<Product> */
    public static function query(): Builder
    {
        return Product::query()->where('is_active', true)->wholesale();
    }

    /** The product with this page address or slug, if a visitor can open it */
    public static function find(string $address): ?Product
    {
        $slug = rawurldecode(basename(rtrim((string) parse_url(trim($address), PHP_URL_PATH), '/')));

        return $slug === '' ? null : self::query()->where('slug', $slug)->first();
    }

    /** "- Name: ৳1,200 (was ৳1,500), in stock (25), minimum order 5, 120 sold → https://…" */
    public static function line(Product $product, ?User $user): string
    {
        $parts = [self::price($product, $user), self::stock(self::units($product))];
        if (($minimum = $product->minOrderQuantity()) > 1) {
            $parts[] = "minimum order {$minimum}";
        }
        if ($product->sold > 0) {
            $parts[] = "{$product->sold} sold";
        }

        return "- {$product->title}: ".implode(', ', $parts).' → '.route('product.show', $product);
    }

    /** Everything on the product's page that helps a visitor decide */
    public static function details(Product $product, ?User $user): string
    {
        $product->load(['category', 'subCategory', 'brand', 'variants', 'options', 'specTable', 'seller', 'sellers']);
        $seller = $product->sellers->first() ?? $product->seller;
        $ratings = $product->reviews()->where('status', 'approved')->fromCustomers();
        $flash = Pricing::flashSaleFor($product);

        $lines = [
            "# {$product->title} → ".route('product.show', $product),
            'Price per unit: '.self::price($product, $user),
            $flash ? "Flash sale \"{$flash->name}\" until ".self::date($flash->ends_at)
                .((int) $flash->quantity > 0 ? ', '.Pricing::flashUnitsLeft($flash).' left at this price' : '') : null,
            'Stock: '.self::stock(self::units($product)),
            'Minimum order: '.$product->minOrderQuantity(),
            self::bulkPrices($product, $user),
            'Category: '.implode(' > ', array_filter([$product->category?->name, $product->subCategory?->name])),
            $product->brand ? 'Brand: '.$product->brand->name : null,
            $product->weight ? 'Approximate weight: '.(float) $product->weight.' kg' : null,
            ($count = $ratings->count()) ? 'Customer rating: '.round((float) $ratings->avg('rating'), 1)." of 5 ({$count} reviews)" : null,
            $seller?->store_name ? 'Sold by: '.$seller->store_name : null,
            $product->is_retail && filled($product->retail_url) ? 'Single pieces (retail): '.$product->retail_url : null,
            self::delivery($product),
        ];

        foreach ($product->variants as $variant) {
            $lines[] = "Variant {$variant->name}: ".Money::format(Pricing::unitPrice($product, $variant, 1, $user)['price']).', '.self::stock($variant->stock);
        }
        foreach ($product->options as $option) {
            $values = collect((array) $option->values)->map(fn ($value) => is_array($value) ? ($value['label'] ?? $value['name'] ?? $value['value'] ?? '') : $value)->filter()->implode(', ');
            $lines[] = "Option {$option->name}".($values !== '' ? ": {$values}" : '');
        }
        foreach ((array) $product->getAttribute('attributes') as $attribute) {
            if (! empty($attribute['name']) && ! empty($attribute['values'])) {
                $lines[] = $attribute['name'].': '.implode(', ', (array) $attribute['values']);
            }
        }
        foreach ($product->specSheet() as $group) {
            foreach ($group['rows'] as $row) {
                $lines[] = "{$row['label']}: {$row['value']}";
            }
        }

        $description = PublicContent::plain($product->short_description.' '.$product->description);
        $lines[] = $description !== '' ? "\nDescription: ".Str::limit($description, 3000) : null;

        return implode("\n", array_filter($lines));
    }

    /** "৳1,200", "৳1,000 – ৳1,400" for variants, with the regular price when it is lower now */
    private static function price(Product $product, ?User $user): string
    {
        $variants = $product->variants->sortBy(fn ($variant) => (float) $variant->price);
        $low = Pricing::unitPrice($product, $variants->first(), 1, $user);
        $high = $variants->count() > 1 ? Pricing::unitPrice($product, $variants->last(), 1, $user) : $low;

        $text = Money::format($low['price']).($high['price'] > $low['price'] ? ' – '.Money::format($high['price']).' depending on the variant' : '');

        return $text.($low['regular'] > $low['price'] ? ' (was '.Money::format($low['regular']).')' : '');
    }

    /** The same rules as the product page: exact tiers for wholesale customers, "from" for guests unless hidden */
    private static function bulkPrices(Product $product, ?User $user): ?string
    {
        $tiers = Pricing::wholesaleTiers($product, $user);
        if ($tiers->isEmpty()) {
            return null;
        }
        if ($user?->customer_group_id) {
            return 'Wholesale prices: '.$tiers->map(fn ($tier) => "{$tier->min_quantity}+ units ".Money::format($tier->price).' each')->implode(', ');
        }

        $apply = ' with a wholesale account, apply at '.route('wholesale.apply');

        return Setting::get('wholesale_hide_prices_for_guests', '0') === '1'
            ? 'Bulk prices are available'.$apply
            : 'Wholesale prices: from '.Money::format($tiers->min('price')).' each for '.$tiers->min('min_quantity').'+ units'.$apply;
    }

    private static function delivery(Product $product): string
    {
        return 'Delivery: '.collect(Delivery::options($product))
            ->map(fn ($option) => implode(' ', array_filter([$option['label'], $option['rate'], $option['time'] ? "({$option['time']})" : ''])))
            ->implode('; ').(Delivery::isLocal($product) ? ', in stock locally' : '. '.StoreSettings::get('customs_note'));
    }

    private static function units(Product $product): int
    {
        return (int) ($product->variants->isNotEmpty() ? $product->variants->sum('stock') : $product->stock);
    }

    private static function stock(int|string|null $units): string
    {
        return (int) $units > 0 ? "in stock ({$units})" : 'out of stock';
    }

    /** A stored (UTC) time on the shop's clock */
    public static function date(string|\DateTimeInterface $time): string
    {
        return CarbonImmutable::parse($time)->setTimezone(config('app.shop_timezone'))->format('j F Y, H:i');
    }
}
