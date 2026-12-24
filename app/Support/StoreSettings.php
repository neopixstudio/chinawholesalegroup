<?php

namespace App\Support;

use App\Models\Setting;
use Carbon\CarbonImmutable;

/**
 * Store-wide business rules kept in the settings table. Defaults match what
 * the storefront used to hard-code, so nothing changes until an admin edits them.
 */
class StoreSettings
{
    public const DEFAULTS = [
        'advance_percent' => '70',
        'shipping_air_rate' => '৳750 / ৳1150 per kg',
        'shipping_air_time' => '12 - 30 days',
        'shipping_sea_rate' => '৳120 / ৳180 per kg',
        'shipping_sea_time' => '35 - 60 days',
        'customs_note' => 'Customs clearing and duty included in the shipping charge',
        'weight_note' => 'উল্লেখিত পণ্যের ওজন সম্পূর্ণ সঠিক নয়, আনুমানিক মাত্র। বাংলাদেশ আসার পর পণ্যটির প্রকৃত ওজন মেপে শিপিং চার্জ হিসেব করা হবে।',
        'min_order_quantity' => '1',
        'prices_include_tax' => '1',
        'offer_enabled' => '1',
        'offer_percent' => '7',
        'offer_title' => 'Business Hours Offer',
        'offer_note' => 'অফার চলবে সীমিত সময়ের জন্য।',
        'offer_ends_at' => '',
        'vip_enabled' => '1',
        'vip_threshold' => '100000',
        'vip_title' => 'VIP Customer',
        'vip_description' => 'Order ৳1,00,000 or more in a month to become a VIP Customer and enjoy these benefits for the whole of the next month.',
        'vip_perks' => "5-8% flat discount on every order\nOne month free e-commerce subscription\nOrder with only 50% advance payment\nPriority customer service",
        'manager_name' => '',
        'manager_phone' => '',
        'manager_message' => 'Hi, I am your account manager. Feel free to contact me for any help with your orders.',
        'contact_hours' => "Saturday - Thursday\n9:00 AM - 6:00 PM (BDT)",
        'points_per_100' => '1',
        'points_redeem_enabled' => '0',
        'points_value' => '1',
        'points_min_redeem' => '100',
        'points_max_percent' => '50',
        'points_vip_multiplier' => '1',
    ];

    private static ?array $values = null;

    public static function all(): array
    {
        return self::$values ??= array_merge(
            self::DEFAULTS,
            array_filter(Setting::whereIn('key', array_keys(self::DEFAULTS))->pluck('value', 'key')->all(), fn ($v) => $v !== null),
        );
    }

    public static function get(string $key): string
    {
        return (string) (self::all()[$key] ?? '');
    }

    /** Forget cached values, e.g. after the admin saves. */
    public static function flush(): void
    {
        self::$values = null;
    }

    public static function advancePercent(): float
    {
        return min(100, max(0, (float) self::get('advance_percent')));
    }

    /** The store-wide percentage offer, if it is switched on and has not ended. */
    public static function offerPercent(): float
    {
        if (self::get('offer_enabled') !== '1' || ($ends = self::offerEndsAt()) && $ends->isPast()) {
            return 0;
        }

        return min(100, max(0, (float) self::get('offer_percent')));
    }

    public static function offerEndsAt(): ?CarbonImmutable
    {
        $value = self::get('offer_ends_at');

        return $value ? CarbonImmutable::parse($value) : null;
    }

    public static function vipPerks(): array
    {
        return array_values(array_filter(array_map('trim', explode("\n", self::get('vip_perks')))));
    }

    public static function shippingOptions(): array
    {
        return [
            'air' => ['icon' => 'Plane', 'label' => 'By Air', 'rate' => self::get('shipping_air_rate'), 'time' => self::get('shipping_air_time')],
            'sea' => ['icon' => 'Ship', 'label' => 'By Sea', 'rate' => self::get('shipping_sea_rate'), 'time' => self::get('shipping_sea_time')],
        ];
    }
}
