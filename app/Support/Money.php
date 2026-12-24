<?php

namespace App\Support;

use App\Models\Country;
use App\Models\Currency;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Storefront prices. Everything is stored and charged in the base currency
 * (BDT); shoppers may view prices in the currency of any market the store
 * sells into, converted at the latest exchange rate.
 */
class Money
{
    /** The base currency plus the currency of every active market that has a rate. */
    public static function storefrontCurrencies(): Collection
    {
        return once(fn () => self::loadCurrencies());
    }

    private static function loadCurrencies(): Collection
    {
        $base = Currencies::base();
        $codes = Country::where('is_market', true)->where('is_active', true)->whereNotNull('currency_code')
            ->pluck('currency_code')->push($base)->map(fn ($code) => strtoupper($code))->unique();

        return Currency::where('is_active', true)->whereIn('code', $codes)
            ->orderByDesc('is_base')->orderBy('code')->get()
            ->map(function (Currency $currency) {
                try {
                    $rate = Currencies::rate($currency->code);
                } catch (ValidationException) {
                    return null;
                }

                return ['code' => $currency->code, 'name' => $currency->name, 'symbol' => $currency->symbol, 'decimals' => (int) $currency->decimals, 'rate' => $rate];
            })
            ->filter()->values();
    }

    /** @return array{code: string, name: string, symbol: string, decimals: int, rate: float} */
    public static function display(): array
    {
        $currencies = self::storefrontCurrencies();
        $chosen = session('currency');

        return $currencies->firstWhere('code', $chosen)
            ?? $currencies->first()
            ?? ['code' => 'BDT', 'name' => 'Bangladeshi Taka', 'symbol' => '৳', 'decimals' => 2, 'rate' => 1.0];
    }

    public static function isBase(): bool
    {
        return self::display()['code'] === Currencies::base();
    }

    /** A base-currency amount in the shopper's currency. */
    public static function convert(float|string|null $amount): float
    {
        return round((float) $amount / self::display()['rate'], self::display()['decimals']);
    }

    /** "৳1,250" or "$10.25"; $base keeps the amount in the currency it is charged in. */
    public static function format(float|string|null $amount, bool $base = false): string
    {
        if ($base) {
            $value = (float) $amount;
            $symbol = self::storefrontCurrencies()->firstWhere('code', Currencies::base())['symbol'] ?? '৳';
        } else {
            $value = self::convert($amount);
            $symbol = self::display()['symbol'];
        }

        return $symbol . number_format($value, $value == round($value) ? 0 : 2);
    }
}
