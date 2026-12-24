<?php

namespace App\Support;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\TrackingEvent;

/**
 * Ecommerce + custom analytics events.
 *
 * Events are pushed to window.dataLayer (Google Tag Manager) in GA4's
 * recommended format, and optionally mirrored to GA4 (gtag), Meta Pixel and
 * TikTok Pixel. Names and on/off switches come from Admin → SEO → Tracking events.
 */
class Tracking
{
    /** GA4 name => [label, Meta Pixel event, TikTok event]. */
    public const STANDARD = [
        'view_item'        => ['Product viewed', 'ViewContent', 'ViewContent'],
        'view_item_list'   => ['Category / product list viewed', null, null],
        'search'           => ['Search', 'Search', 'Search'],
        'add_to_cart'      => ['Added to cart', 'AddToCart', 'AddToCart'],
        'remove_from_cart' => ['Removed from cart', null, null],
        'add_to_wishlist'  => ['Added to wishlist', 'AddToWishlist', 'AddToWishlist'],
        'view_cart'        => ['Cart viewed', null, null],
        'begin_checkout'   => ['Checkout started', 'InitiateCheckout', 'InitiateCheckout'],
        'purchase'         => ['Order placed (purchase)', 'Purchase', 'PlaceAnOrder'],
        'sign_up'          => ['Account created', 'CompleteRegistration', 'CompleteRegistration'],
        'login'            => ['Logged in', null, null],
        'generate_lead'    => ['Contact / wholesale form sent', 'Lead', 'SubmitForm'],
    ];

    private const SESSION_KEY = 'tracking_events';

    /** Events for the page currently being rendered. */
    private static array $events = [];

    private static ?int $app = null;

    // ------------------------------------------------------------------ settings

    public static function settings(): array
    {
        $keys = ['trk_send_ga4', 'trk_send_meta', 'trk_send_tiktok', 'trk_debug'];
        foreach (array_keys(self::STANDARD) as $event) {
            $keys[] = "trk_{$event}_enabled";
            $keys[] = "trk_{$event}_name";
        }
        $stored = Setting::whereIn('key', $keys)->pluck('value', 'key')->all();

        $values = ['trk_send_ga4' => '1', 'trk_send_meta' => '1', 'trk_send_tiktok' => '1', 'trk_debug' => '0'];
        foreach (array_keys(self::STANDARD) as $event) {
            $values["trk_{$event}_enabled"] = '1';
            $values["trk_{$event}_name"] = $event;
        }

        return array_merge($values, array_filter($stored, fn ($v) => $v !== null && $v !== ''));
    }

    // ------------------------------------------------------------------ recording

    /** Add an event to the page being rendered now. */
    public static function event(string $name, array $params = []): void
    {
        self::resetPerApp();
        self::$events[] = ['event' => $name, 'params' => $params];
    }

    /** Keep an event for the next page (use before a redirect). */
    public static function flash(string $name, array $params = []): void
    {
        if (app()->runningInConsole() && ! app()->runningUnitTests()) {
            return;
        }
        session()->push(self::SESSION_KEY, ['event' => $name, 'params' => $params]);
    }

    /** GA4 ecommerce item. */
    public static function item(Product $product, ?ProductVariant $variant = null, int $quantity = 1, ?float $price = null): array
    {
        $product->loadMissing(['category', 'subCategory', 'brand']);

        return array_filter([
            'item_id'        => (string) ($variant?->sku ?: $product->id),
            'item_name'      => $product->title,
            'item_brand'     => $product->brand?->name,
            'item_category'  => $product->category?->name,
            'item_category2' => $product->subCategory?->name,
            'item_variant'   => $variant?->name,
            'price'          => round((float) ($price ?? $variant?->price ?? $product->base_price), 2),
            'quantity'       => $quantity,
        ], fn ($v) => $v !== null && $v !== '');
    }

    /** GA4 item from a CartService line. */
    public static function cartItem(array $line): array
    {
        $product = Product::with(['category', 'subCategory', 'brand'])->find($line['product_id']);
        $variant = $line['variant_id'] ? ProductVariant::find($line['variant_id']) : null;

        return $product
            ? self::item($product, $variant, (int) $line['quantity'], (float) $line['unit_price'])
            : ['item_id' => (string) $line['product_id'], 'item_name' => $line['product']['title'] ?? '', 'price' => (float) $line['unit_price'], 'quantity' => (int) $line['quantity']];
    }

    /** value + currency + items, the shape most GA4 ecommerce events use. */
    public static function ecommerce(array $items, ?float $value = null, array $extra = []): array
    {
        return array_merge([
            'currency' => Seo::currency(),
            'value'    => round($value ?? collect($items)->sum(fn ($i) => ($i['price'] ?? 0) * ($i['quantity'] ?? 1)), 2),
            'items'    => array_values($items),
        ], $extra);
    }

    // ------------------------------------------------------------------ output

    /** Everything the storefront script needs, or null when no tracking tool is configured. */
    public static function payload(): ?array
    {
        self::resetPerApp();

        $settings = self::settings();
        $hasTool = Seo::trackingId('seo_gtm_id') || Seo::trackingId('seo_ga4_id') || Seo::trackingId('seo_fb_pixel_id') || Seo::trackingId('seo_tiktok_pixel_id');
        $debug = $settings['trk_debug'] === '1' && auth('admin')->check();

        $queued = array_merge(session()->pull(self::SESSION_KEY, []), self::$events);
        self::$events = [];

        if (! $hasTool && ! $debug) {
            return null;
        }

        $events = [];
        foreach ($queued as $e) {
            $name = $e['event'];
            if (isset(self::STANDARD[$name])) {
                if (($settings["trk_{$name}_enabled"] ?? '1') !== '1') {
                    continue;
                }
                $events[] = [
                    'event'  => $settings["trk_{$name}_name"] ?: $name,
                    'params' => $e['params'],
                    'meta'   => self::STANDARD[$name][1],
                    'tiktok' => self::STANDARD[$name][2],
                    'ecommerce' => isset($e['params']['items']),
                    'dedupe' => $name === 'purchase' ? 'purchase:' . ($e['params']['transaction_id'] ?? '') : null,
                ];
            } else {
                $events[] = ['event' => $name, 'params' => $e['params'], 'meta' => null, 'tiktok' => null, 'ecommerce' => false, 'dedupe' => null];
            }
        }

        return [
            'events'   => $events,
            'custom'   => TrackingEvent::forStorefront(),
            'currency' => Seo::currency(),
            'ga4'      => $settings['trk_send_ga4'] === '1' && Seo::trackingId('seo_ga4_id') !== null,
            'meta'     => $settings['trk_send_meta'] === '1' && Seo::trackingId('seo_fb_pixel_id') !== null,
            'tiktok'   => $settings['trk_send_tiktok'] === '1' && Seo::trackingId('seo_tiktok_pixel_id') !== null,
            'debug'    => $debug,
        ];
    }

    private static function resetPerApp(): void
    {
        if (self::$app !== spl_object_id(app())) {
            self::$events = [];
            self::$app = spl_object_id(app());
        }
    }
}
