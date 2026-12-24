<?php

namespace App\Admin\Resources;

use App\Admin\Column;
use App\Admin\Field;
use App\Admin\Resource;
use App\Models\ShippingCarrier;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ShippingCarrierResource extends Resource
{
    public static string $uri = 'shipping/carriers';

    public static string $model = ShippingCarrier::class;

    public static string $title = 'Shipping Carriers';

    public static string $singular = 'Carrier';

    public static string $subtitle = 'Shipping companies or services shown on calculator results.';

    public static array $search = ['name', 'code'];

    public function fields(): array
    {
        return [
            Field::text('name', 'Name')->required()->help('e.g. Global Shipping'),
            Field::text('code', 'Code')->required()->rules(['alpha_dash', 'max:20'])->help('Short code; its first 3 letters show as a badge when there is no logo'),
            Field::url('tracking_url', 'Tracking URL')->help('Optional. Use {tracking} where the tracking number goes.'),
            Field::number('sort_order', 'Sort order')->default(0),
            Field::boolean('is_active', 'Active')->default(true),
            Field::textarea('description', 'Description'),
            Field::image('logo', 'Logo'),
        ];
    }

    public function rules(?Model $model): array
    {
        return ['code' => ['required', 'alpha_dash', 'max:20', 'unique:shipping_carriers,code,'.$model?->id]];
    }

    public function columns(): array
    {
        return [
            Column::make('logo', 'Logo', 'image')->value(fn ($carrier) => $carrier->logoUrl()),
            Column::make('name', 'Carrier'),
            Column::make('code', 'Code', 'code'),
            Column::make('rates_count', 'Rates', 'number'),
            Column::make('is_active', 'Active', 'boolean'),
        ];
    }

    public function query(): Builder
    {
        return static::$model::query()->withCount('rates')->orderBy('sort_order')->orderBy('name');
    }
}
