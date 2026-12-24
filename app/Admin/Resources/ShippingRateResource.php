<?php

namespace App\Admin\Resources;

use App\Admin\Column;
use App\Admin\Field;
use App\Admin\Resource;
use App\Models\ShippingCarrier;
use App\Models\ShippingCategory;
use App\Models\ShippingContentType;
use App\Models\ShippingRate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ShippingRateResource extends Resource
{
    public static string $uri = 'shipping/rates';

    public static string $model = ShippingRate::class;

    public static string $title = 'Shipping Rates';

    public static string $singular = 'Shipping rate';

    public static string $subtitle = 'Prices the shipping calculator quotes, per carrier and route. Amounts are in the base currency.';

    public static array $search = ['name', 'origin_hub', 'destination_hub', 'postal_codes'];

    public function fields(): array
    {
        return [
            // Who & where
            Field::belongsTo('shipping_carrier_id', 'Carrier', fn () => ShippingCarrier::orderBy('sort_order')->orderBy('name')->pluck('name', 'id')->all())->required(),
            Field::text('name', 'Internal name')->help('Only shown in admin, e.g. "GZ → DHK air regular"'),
            Field::select('order_type', 'Order type', ShippingRate::ORDER_TYPES)->required()->default('any'),
            Field::number('priority', 'Priority')->default(0)->help('Higher priority rates are listed first when costs tie'),
            Field::belongsTo('source_country_id', 'From (source country)', Options::countries())->required(),
            Field::belongsTo('destination_country_id', 'To (destination country)', Options::countries())->required(),
            Field::text('origin_hub', 'Origin warehouse / hub')->help('e.g. Guangzhou Warehouse No.5, CN'),
            Field::text('destination_hub', 'Destination warehouse / hub')->help('e.g. Mirpur Sagufta Warehouse, BD'),
            Field::textarea('postal_codes', 'Destination postal codes')
                ->help('Leave empty for the whole country. Separate with commas or new lines. Exact "1202", prefix "12*" or range "1200-1299".'),

            // What
            Field::select('shipping_mode', 'Shipping mode', ShippingRate::MODES)->required()->default('cargo'),
            Field::select('shipping_type', 'Shipping type', ShippingRate::TYPES)->required()->default('air'),
            Field::belongsTo('shipping_content_type_id', 'Contains', fn () => ShippingContentType::orderBy('sort_order')->pluck('name', 'id')->all())
                ->help('Leave as "None" to accept every content type'),
            Field::many('categories', 'Product categories', fn () => ShippingCategory::orderBy('sort_order')->orderBy('name')->pluck('name', 'id')->all())
                ->help('Leave all unticked to apply to every category'),

            // Pricing
            Field::select('rate_basis', 'Charge by', ShippingRate::BASES)->required()->default('per_kg'),
            Field::money('base_price', 'Main price (per unit)')->required()->default(0)
                ->help('Used when no slab matches. For flat rates this is the price per shipment.'),
            Field::repeater('slabs', 'Weight slabs', [
                Field::number('min', 'From (kg / CBM)'),
                Field::number('max', 'To (empty = no limit)'),
                Field::money('price', 'Price per unit'),
            ])->help('Tiered price per unit. E.g. 0.1 → 5 kg at 1180, 5.1 → 20 kg at 1160.'),
            Field::number('min_weight', 'Minimum chargeable weight (kg)')->default(0)->rules(['min:0']),
            Field::number('max_weight', 'Maximum weight (kg)')->rules(['min:0'])->help('Parcels heavier than this do not get this rate'),
            Field::number('weight_step', 'Round weight up to (kg)')->default(0)->rules(['min:0'])->help('e.g. 0.5 rounds 1.2 kg up to 1.5 kg. 0 = no rounding.'),
            Field::number('volumetric_divisor', 'Volumetric divisor')->default(0)->rules(['integer', 'min:0'])
                ->help('L×W×H (cm) ÷ divisor = volumetric kg; the higher of actual and volumetric is charged. Air is usually 6000 or 5000. 0 = off.'),
            Field::money('min_charge', 'Minimum charge')->default(0),
            Field::money('handling_fee', 'Handling fee (per shipment)')->default(0),
            Field::number('surcharge_percent', 'Fuel / risk surcharge (%)')->default(0)->rules(['min:0', 'max:100']),

            // Delivery
            Field::number('transit_days_min', 'Delivery time from (days)')->rules(['integer', 'min:0']),
            Field::number('transit_days_max', 'Delivery time to (days)')->rules(['integer', 'min:0', 'gte:transit_days_min']),
            Field::text('process_title', 'Delivery process title')->wide()->help('Shown in the expanded result, e.g. "Delivery steps from start to finish (Cargo)"'),
            Field::textarea('process_description', 'Delivery process description'),
            Field::repeater('steps', 'Delivery steps', [
                Field::text('title', 'Step, e.g. China Warehouse'),
                Field::text('subtitle', 'Detail, e.g. Receive & Ready to Ship'),
            ]),

            // Availability
            Field::date('valid_from', 'Valid from'),
            Field::date('valid_until', 'Valid until')->rules(['after_or_equal:valid_from']),
            Field::boolean('is_active', 'Active')->default(true),
        ];
    }

    public function rules(?Model $model): array
    {
        return [
            'slabs.*.min' => ['nullable', 'numeric', 'min:0'],
            'slabs.*.max' => ['nullable', 'numeric', 'min:0'],
            'slabs.*.price' => ['required', 'numeric', 'min:0'],
            'steps.*.title' => ['nullable', 'string', 'max:100'],
            'steps.*.subtitle' => ['nullable', 'string', 'max:150'],
            'postal_codes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function filters(): array
    {
        return [
            'shipping_carrier_id' => ['Carrier', ShippingCarrier::orderBy('name')->pluck('name', 'id')->all()],
            'shipping_mode' => ['Mode', ShippingRate::MODES],
            'shipping_type' => ['Type', ShippingRate::TYPES],
            'is_active' => ['Status', ['1' => 'Active', '0' => 'Inactive']],
        ];
    }

    public function actions(): array
    {
        return ['duplicate' => ['Duplicate', null]];
    }

    public function runAction(string $action, Model $model): string
    {
        if ($action !== 'duplicate') {
            abort(404);
        }

        DB::transaction(function () use ($model) {
            $copy = $model->replicate();
            $copy->name = trim(($model->name ?: 'Rate #'.$model->id).' (copy)');
            $copy->is_active = false;
            $copy->save();
            $copy->categories()->sync($model->categories()->pluck('shipping_categories.id'));
        });

        return 'Rate duplicated. The copy is inactive until you switch it on.';
    }

    public function columns(): array
    {
        return [
            Column::make('carrier', 'Carrier')->value(fn ($rate) => $rate->carrier?->name),
            Column::make('route', 'Route')->value(fn ($rate) => ($rate->sourceCountry?->name ?? '?').' → '.($rate->destinationCountry?->name ?? '?')
                .($rate->postal_codes ? ' ('.count(ShippingRate::postalPatterns($rate->postal_codes)).' postal rules)' : '')),
            Column::make('service', 'Service')->value(fn ($rate) => (ShippingRate::MODES[$rate->shipping_mode] ?? $rate->shipping_mode).' · '.(ShippingRate::TYPES[$rate->shipping_type] ?? $rate->shipping_type)),
            Column::make('applies', 'Applies to')->value(fn ($rate) => collect([
                $rate->order_type !== 'any' ? ShippingRate::ORDER_TYPES[$rate->order_type] : null,
                $rate->contentType?->name,
                $rate->categories->isEmpty() ? 'All categories' : $rate->categories->pluck('name')->take(3)->implode(', ').($rate->categories->count() > 3 ? ' +'.($rate->categories->count() - 3) : ''),
            ])->filter()->implode(' · ')),
            Column::make('price', 'Price')->value(fn ($rate) => '৳'.number_format((float) $rate->base_price, 2).' / '.$rate->unitLabel()
                .(count($rate->slabs ?? []) ? ' · '.count($rate->slabs).' slabs' : '')),
            Column::make('transit', 'Delivery')->value(fn ($rate) => $rate->transitLabel()),
            Column::make('is_active', 'Active', 'boolean'),
        ];
    }

    public function query(): Builder
    {
        return static::$model::query()
            ->with(['carrier:id,name', 'sourceCountry:id,name', 'destinationCountry:id,name', 'contentType:id,name', 'categories:id,name'])
            ->orderByDesc('is_active')->orderByDesc('priority')->latest('id');
    }
}
