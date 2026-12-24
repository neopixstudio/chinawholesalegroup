<?php

namespace App\Support;

use App\Models\HsCode;

/**
 * Bangladesh import duties on an assessable value (CIF + 1% landing charge),
 * each on its own base as Customs assesses them:
 * CD and RD on the assessable value; SD on value + CD + RD;
 * VAT and AT on value + CD + RD + SD; AIT on the assessable value.
 */
class ImportDuty
{
    /** @return array{customs_duty: float, regulatory_duty: float, supplementary_duty: float, vat: float, advance_income_tax: float, advance_tax: float} */
    public static function calculate(HsCode $hs, float $assessableValue): array
    {
        $pct = fn ($rate) => (float) $rate / 100;
        $cd = $assessableValue * $pct($hs->customs_duty);
        $rd = $assessableValue * $pct($hs->regulatory_duty);
        $sd = ($assessableValue + $cd + $rd) * $pct($hs->supplementary_duty);
        $vatBase = $assessableValue + $cd + $rd + $sd;

        return array_map(fn ($v) => round($v, 2), [
            'customs_duty' => $cd,
            'regulatory_duty' => $rd,
            'supplementary_duty' => $sd,
            'vat' => $vatBase * $pct($hs->vat),
            'advance_income_tax' => $assessableValue * $pct($hs->advance_income_tax),
            'advance_tax' => $vatBase * $pct($hs->advance_tax),
        ]);
    }

    /** All duties together as a percentage of the assessable value. */
    public static function incidence(HsCode $hs): float
    {
        return round(array_sum(self::calculate($hs, 100)), 2);
    }
}
