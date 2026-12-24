<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * A price list for one carrier on one route (source country → destination
 * country, optionally limited to postal codes), for some shipping categories
 * and one content type. Prices are in the base currency.
 */
class ShippingRate extends Model
{
    public const ORDER_TYPES = ['any' => 'Both order types', 'buy_ship' => 'Buy and Ship For Me', 'ship_only' => 'Only Ship For Me'];

    public const MODES = ['cargo' => 'Cargo', 'international' => 'International', 'express' => 'Express'];

    public const TYPES = ['air' => 'By Air', 'sea' => 'By Sea', 'road' => 'By Road', 'rail' => 'By Rail'];

    public const BASES = ['per_kg' => 'Per kg', 'per_cbm' => 'Per CBM (cubic metre)', 'flat' => 'Flat price per shipment'];

    protected $fillable = [
        'shipping_carrier_id', 'name', 'order_type', 'source_country_id', 'destination_country_id', 'postal_codes',
        'origin_hub', 'destination_hub', 'shipping_mode', 'shipping_type', 'shipping_content_type_id', 'rate_basis',
        'base_price', 'slabs', 'min_weight', 'max_weight', 'weight_step', 'volumetric_divisor', 'min_charge',
        'handling_fee', 'surcharge_percent', 'transit_days_min', 'transit_days_max', 'process_title',
        'process_description', 'steps', 'priority', 'valid_from', 'valid_until', 'is_active',
    ];

    protected $casts = [
        'slabs' => 'array',
        'steps' => 'array',
        'is_active' => 'boolean',
        'valid_from' => 'date',
        'valid_until' => 'date',
    ];

    public function carrier(): BelongsTo
    {
        return $this->belongsTo(ShippingCarrier::class, 'shipping_carrier_id');
    }

    public function sourceCountry(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'source_country_id');
    }

    public function destinationCountry(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'destination_country_id');
    }

    public function contentType(): BelongsTo
    {
        return $this->belongsTo(ShippingContentType::class, 'shipping_content_type_id');
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(ShippingCategory::class);
    }

    /** Active, inside its validity window, with an active carrier. */
    public function scopeAvailable(Builder $query): Builder
    {
        $today = now()->toDateString();

        return $query->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('valid_from')->orWhereDate('valid_from', '<=', $today))
            ->where(fn ($q) => $q->whereNull('valid_until')->orWhereDate('valid_until', '>=', $today))
            ->whereHas('carrier', fn ($q) => $q->where('is_active', true));
    }

    /**
     * Whether the rate serves this postal code. A rate without codes serves the
     * whole country. Codes may be exact ("1202"), a prefix ("12*") or a numeric
     * range ("1200-1299"), separated by commas or new lines.
     */
    public function servesPostalCode(?string $postalCode): bool
    {
        $patterns = self::postalPatterns($this->postal_codes);

        if ($patterns === []) {
            return true;
        }

        $code = strtoupper(preg_replace('/\s+/', '', (string) $postalCode));

        if ($code === '') {
            return false;
        }

        foreach ($patterns as $pattern) {
            if (str_ends_with($pattern, '*')) {
                if (str_starts_with($code, rtrim($pattern, '*'))) {
                    return true;
                }
            } elseif (preg_match('/^(\d+)-(\d+)$/', $pattern, $m)) {
                if (ctype_digit($code) && (int) $code >= (int) $m[1] && (int) $code <= (int) $m[2]) {
                    return true;
                }
            } elseif ($pattern === $code) {
                return true;
            }
        }

        return false;
    }

    /** @return string[] */
    public static function postalPatterns(?string $value): array
    {
        return collect(preg_split('/[\s,;]+/', strtoupper((string) $value)))
            ->filter(fn ($p) => $p !== '')
            ->values()->all();
    }

    /**
     * Weight slabs sorted by their lower bound, with numbers cast.
     *
     * @return array<int, array{min: float, max: float|null, price: float}>
     */
    public function normalizedSlabs(): array
    {
        return collect($this->slabs ?? [])
            ->filter(fn ($slab) => is_array($slab) && is_numeric($slab['price'] ?? null))
            ->map(fn ($slab) => [
                'min' => (float) ($slab['min'] ?? 0),
                'max' => is_numeric($slab['max'] ?? null) ? (float) $slab['max'] : null,
                'price' => (float) $slab['price'],
            ])
            ->sortBy('min')->values()->all();
    }

    /**
     * The unit price for this many units. Slabs are read as steps: the last slab
     * starting at or below the amount applies, so small gaps between entered
     * ranges (5 → 5.1 kg) never leave a weight unpriced. Below the first slab
     * the first one applies; above the last slab's upper bound, or with no
     * slabs at all, the base price does.
     */
    public function unitPriceFor(float $units): float
    {
        $index = $this->slabIndexFor($units);

        return $index === null ? (float) $this->base_price : $this->normalizedSlabs()[$index]['price'];
    }

    /** Position of the slab that prices this many units in normalizedSlabs(), or null for the base price. */
    public function slabIndexFor(float $units): ?int
    {
        $slabs = $this->normalizedSlabs();

        if ($slabs === []) {
            return null;
        }

        $match = 0;
        foreach ($slabs as $i => $slab) {
            if ($units >= $slab['min']) {
                $match = $i;
            }
        }

        $lastIndex = count($slabs) - 1;
        if ($match === $lastIndex && $slabs[$lastIndex]['max'] !== null && $units > $slabs[$lastIndex]['max']) {
            return null;
        }

        return $match;
    }

    public function unitLabel(): string
    {
        return match ($this->rate_basis) {
            'per_cbm' => 'CBM',
            'flat' => 'shipment',
            default => 'Kg',
        };
    }

    public function transitLabel(): ?string
    {
        $min = $this->transit_days_min;
        $max = $this->transit_days_max;

        if (! $min && ! $max) {
            return null;
        }

        return ($min && $max && $min !== $max ? "{$min}-{$max}" : ($max ?: $min)).' Business Days';
    }
}
