<?php

namespace App\Support;

use App\Models\Setting;

/** Commission rates and payout rules for sellers and affiliates, kept in the settings table. */
class MarketplaceSettings
{
    public const DEFAULTS = [
        'marketplace_seller_commission' => '10',
        'marketplace_affiliate_commission' => '5',
        'marketplace_hold_days' => '7',
        'marketplace_min_payout' => '500',
        'marketplace_cookie_days' => '30',
    ];

    public static function get(string $key): string
    {
        $value = Setting::get($key);

        return $value === null || $value === '' ? self::DEFAULTS[$key] : (string) $value;
    }

    public static function all(): array
    {
        return array_combine(array_keys(self::DEFAULTS), array_map(fn ($key) => self::get($key), array_keys(self::DEFAULTS)));
    }

    public static function sellerRate(): float
    {
        return (float) self::get('marketplace_seller_commission');
    }

    public static function affiliateRate(): float
    {
        return (float) self::get('marketplace_affiliate_commission');
    }

    public static function holdDays(): int
    {
        return (int) self::get('marketplace_hold_days');
    }

    public static function minPayout(): float
    {
        return (float) self::get('marketplace_min_payout');
    }

    public static function cookieDays(): int
    {
        return max(1, (int) self::get('marketplace_cookie_days'));
    }
}
