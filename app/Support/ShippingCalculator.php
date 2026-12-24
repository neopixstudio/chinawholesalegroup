<?php

namespace App\Support;

use App\Models\Country;
use App\Models\Setting;
use App\Models\ShippingCategory;
use App\Models\ShippingContentType;
use App\Models\ShippingRate;
use Illuminate\Support\Collection;

/**
 * Prices a parcel against every rate that serves its route, category and
 * contents. All amounts are in the base currency; the storefront converts
 * them for display.
 *
 * For each rate:
 *   volumetric kg  = L × W × H (cm) ÷ volumetric divisor   (when the rate sets one)
 *   chargeable kg  = max(actual kg, volumetric kg, rate minimum), rounded up to the weight step
 *   units          = chargeable kg | CBM (L × W × H ÷ 1,000,000) | 1 for flat rates
 *   freight        = units × slab price (flat: the base price)
 *   total          = max(freight + surcharge % + handling fee, minimum charge)
 */
class ShippingCalculator
{
    public const SETTINGS = [
        'shipping_calc_enabled' => '1',
        'shipping_calc_title' => 'Shipping Cost Calculator',
        'shipping_calc_intro' => 'Estimate the shipping cost of your parcel before you order. Final charges are confirmed after your parcel is weighed at our warehouse.',
        'shipping_calc_buy_ship_url' => '/products',
        'shipping_calc_ship_only_url' => '/contact',
        'shipping_calc_default_source_id' => '',
        'shipping_calc_default_destination_id' => '',
        'shipping_calc_disclaimer' => 'Rates are estimates. The final cost is calculated from the actual or volumetric weight measured at the destination warehouse.',
        'shipping_calc_log_quotes' => '1',
    ];

    public static function settings(): array
    {
        return once(fn () => array_merge(
            self::SETTINGS,
            array_filter(Setting::whereIn('key', array_keys(self::SETTINGS))->pluck('value', 'key')->all(), fn ($v) => $v !== null),
        ));
    }

    public static function enabled(): bool
    {
        return self::settings()['shipping_calc_enabled'] === '1';
    }

    /**
     * Options for the calculator form: countries that rates ship from and to,
     * active categories and content types.
     */
    public static function formOptions(): array
    {
        $routes = ShippingRate::available()->select('source_country_id', 'destination_country_id')->distinct()->get();
        $countries = Country::whereIn('id', $routes->pluck('source_country_id')->merge($routes->pluck('destination_country_id'))->unique())
            ->orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'code'])
            ->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'code' => $c->code, 'flag' => self::flag($c->code)]);

        $sourceIds = $routes->pluck('source_country_id')->unique()->all();
        $destinationIds = $routes->pluck('destination_country_id')->unique()->all();

        return [
            'sources' => $countries->whereIn('id', $sourceIds)->values(),
            'destinations' => $countries->whereIn('id', $destinationIds)->values(),
            'categories' => ShippingCategory::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'description']),
            'contentTypes' => ShippingContentType::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'description', 'is_default']),
            'orderTypes' => collect(ShippingRate::ORDER_TYPES)->except('any')->map(fn ($label, $value) => ['value' => $value, 'label' => $label])->values(),
        ];
    }

    /**
     * @param  array{order_type: string, source_country_id: int, destination_country_id: int, postal_code?: ?string,
     *               shipping_category_id: int, shipping_content_type_id?: ?int, weight: float|string,
     *               length?: float|string|null, width?: float|string|null, height?: float|string|null}  $input
     * @return Collection<int, array>
     */
    public function quote(array $input): Collection
    {
        $weight = (float) $input['weight'];
        $dims = [(float) ($input['length'] ?? 0), (float) ($input['width'] ?? 0), (float) ($input['height'] ?? 0)];
        $hasDims = min($dims) > 0;
        $volumeCm3 = $hasDims ? $dims[0] * $dims[1] * $dims[2] : 0.0;
        $contentTypeId = $input['shipping_content_type_id'] ?? null;

        $rates = ShippingRate::available()
            ->with(['carrier', 'sourceCountry:id,name,code', 'destinationCountry:id,name,code', 'contentType:id,name,description'])
            ->where('source_country_id', $input['source_country_id'])
            ->where('destination_country_id', $input['destination_country_id'])
            ->whereIn('order_type', ['any', $input['order_type']])
            ->where(fn ($q) => $q->whereDoesntHave('categories')
                ->orWhereHas('categories', fn ($c) => $c->whereKey($input['shipping_category_id'])))
            ->where(fn ($q) => $q->whereNull('shipping_content_type_id')
                ->when($contentTypeId, fn ($q) => $q->orWhere('shipping_content_type_id', $contentTypeId)))
            ->orderByDesc('priority')->orderBy('id')
            ->get();

        return $rates
            ->filter(fn (ShippingRate $rate) => $rate->servesPostalCode($input['postal_code'] ?? null))
            ->map(fn (ShippingRate $rate) => $this->price($rate, $weight, $volumeCm3, $input['order_type']))
            ->filter()
            ->sortBy('total')
            ->values();
    }

    /** One rate's quote, or null when the parcel falls outside the rate's limits. */
    public function price(ShippingRate $rate, float $weight, float $volumeCm3, string $orderType): ?array
    {
        $divisor = (int) $rate->volumetric_divisor;
        $volumetric = $divisor > 0 && $volumeCm3 > 0 ? round($volumeCm3 / $divisor, 3) : 0.0;
        $cbm = round($volumeCm3 / 1_000_000, 4);

        $chargeable = max($weight, $volumetric, (float) $rate->min_weight);
        $step = (float) $rate->weight_step;
        if ($step > 0) {
            $chargeable = ceil(round($chargeable / $step, 6)) * $step;
        }
        $chargeable = round($chargeable, 3);

        if ($rate->max_weight !== null && (float) $rate->max_weight > 0 && $chargeable > (float) $rate->max_weight) {
            return null;
        }

        if ($rate->rate_basis === 'per_cbm') {
            if ($cbm <= 0) {
                return null; // Sea/CBM rates need the parcel's dimensions.
            }
            $units = $cbm;
        } elseif ($rate->rate_basis === 'flat') {
            $units = 1.0;
        } else {
            $units = $chargeable;
        }

        $slabIndex = $rate->rate_basis === 'flat' ? null : $rate->slabIndexFor($units);
        $unitPrice = $rate->rate_basis === 'flat' ? (float) $rate->base_price : $rate->unitPriceFor($units);
        $freight = round($units * $unitPrice, 2);
        $surcharge = round($freight * (float) $rate->surcharge_percent / 100, 2);
        $handling = round((float) $rate->handling_fee, 2);
        $subtotal = $freight + $surcharge + $handling;
        $minCharge = (float) $rate->min_charge;
        $total = round(max($subtotal, $minCharge), 2);

        $settings = self::settings();
        $orderUrl = $orderType === 'ship_only' ? $settings['shipping_calc_ship_only_url'] : $settings['shipping_calc_buy_ship_url'];

        return [
            'id' => $rate->id,
            'carrier' => [
                'name' => $rate->carrier->name,
                'initials' => $rate->carrier->initials(),
                'logo' => $rate->carrier->logoUrl(),
                'description' => $rate->carrier->description,
            ],
            'mode' => $rate->shipping_mode,
            'mode_label' => ShippingRate::MODES[$rate->shipping_mode] ?? ucfirst($rate->shipping_mode),
            'type' => $rate->shipping_type,
            'type_label' => ShippingRate::TYPES[$rate->shipping_type] ?? ucfirst($rate->shipping_type),
            'transit_min' => $rate->transit_days_min,
            'transit_max' => $rate->transit_days_max ?: $rate->transit_days_min,
            'transit_label' => $rate->transitLabel(),
            'basis' => $rate->rate_basis,
            'unit_label' => $rate->unitLabel(),
            'actual_weight' => round($weight, 3),
            'volumetric_weight' => $volumetric,
            'chargeable_weight' => $chargeable,
            'cbm' => $cbm,
            'units' => round($units, 4),
            'unit_price' => $unitPrice,
            'freight' => $freight,
            'surcharge' => $surcharge,
            'surcharge_percent' => (float) $rate->surcharge_percent,
            'handling_fee' => $handling,
            'min_charge' => $minCharge,
            'min_charge_applied' => $minCharge > 0 && $subtotal < $minCharge,
            'total' => $total,
            'base_price' => (float) $rate->base_price,
            'slabs' => collect($rate->normalizedSlabs())->map(fn ($slab, $i) => [
                'label' => self::trim($slab['min']).($slab['max'] !== null ? '-'.self::trim($slab['max']) : '+').($rate->rate_basis === 'per_cbm' ? ' CBM' : 'kg'),
                'price' => $slab['price'],
                'active' => $i === $slabIndex,
            ])->all(),
            'content_type' => $rate->contentType ? ['name' => $rate->contentType->name, 'description' => $rate->contentType->description] : null,
            'route' => [
                'origin' => $rate->origin_hub ?: $rate->sourceCountry?->name,
                'origin_flag' => self::flag($rate->sourceCountry?->code),
                'destination' => $rate->destination_hub ?: $rate->destinationCountry?->name,
                'destination_flag' => self::flag($rate->destinationCountry?->code),
            ],
            'process' => [
                'title' => $rate->process_title,
                'description' => $rate->process_description,
                'steps' => collect($rate->steps ?? [])->filter(fn ($s) => filled($s['title'] ?? null))->map(fn ($s) => [
                    'title' => $s['title'],
                    'subtitle' => $s['subtitle'] ?? null,
                ])->values()->all(),
            ],
            'order_url' => $orderUrl,
        ];
    }

    /** "🇨🇳" from an ISO 3166 alpha-2 code. */
    public static function flag(?string $code): ?string
    {
        $code = strtoupper((string) $code);

        if (! preg_match('/^[A-Z]{2}$/', $code)) {
            return null;
        }

        return mb_chr(0x1F1E6 + ord($code[0]) - 65).mb_chr(0x1F1E6 + ord($code[1]) - 65);
    }

    private static function trim(float $value): string
    {
        return rtrim(rtrim(number_format($value, 3, '.', ''), '0'), '.');
    }
}
