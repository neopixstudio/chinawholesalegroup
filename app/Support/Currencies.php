<?php

namespace App\Support;

use App\Models\Currency;
use App\Models\ExchangeRate;
use Carbon\CarbonInterface;
use Illuminate\Validation\ValidationException;

/** Exchange rates and conversion. Rates say how much base currency (BDT) one unit buys. */
class Currencies
{
    public static function base(): string
    {
        return Currency::where('is_base', true)->value('code') ?? 'BDT';
    }

    /** The latest rate on or before $date; 1 for the base currency. */
    public static function rate(string $code, CarbonInterface|string|null $date = null): float
    {
        if (strtoupper($code) === self::base()) {
            return 1.0;
        }

        $rate = ExchangeRate::whereHas('currency', fn ($q) => $q->where('code', strtoupper($code)))
            ->whereDate('effective_date', '<=', $date ?? now())
            ->orderByDesc('effective_date')->orderByDesc('id')
            ->value('rate');

        if ($rate === null) {
            throw ValidationException::withMessages(['currency' => "There is no exchange rate for {$code} yet. Add one under Settings → Exchange rates."]);
        }

        return (float) $rate;
    }

    public static function convert(float $amount, string $from, string $to, CarbonInterface|string|null $date = null): float
    {
        return round($amount * self::rate($from, $date) / self::rate($to, $date), 2);
    }

    /** @return array<string, string> code => "CNY — Chinese Yuan" */
    public static function options(): array
    {
        return Currency::where('is_active', true)->orderByDesc('is_base')->orderBy('code')->get()
            ->mapWithKeys(fn ($c) => [$c->code => "{$c->code} — {$c->name}"])->all();
    }
}
