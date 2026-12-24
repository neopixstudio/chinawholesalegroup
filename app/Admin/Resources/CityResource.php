<?php

namespace App\Admin\Resources;

use App\Admin\Column;
use App\Admin\Field;
use App\Admin\Resource;
use App\Models\City;
use Illuminate\Database\Eloquent\Builder;

class CityResource extends Resource
{
    public static string $uri = 'locations/cities';
    public static string $model = City::class;
    public static string $title = 'Cities';
    public static string $singular = 'City';

    public function fields(): array
    {
        return [
            Field::belongsTo('state_id', 'State', Options::states())->required(),
            Field::text('name', 'Name')->required(),
            Field::money('shipping_fee', 'Shipping fee (৳)')->help('Optional delivery charge for this city'),
            Field::boolean('is_active', 'Active')->default(true),
        ];
    }

    public function columns(): array
    {
        return [
            Column::make('name', 'Name'),
            Column::make('state.name', 'State'),
            Column::make('state.country.name', 'Country'),
            Column::make('shipping_fee', 'Shipping fee', 'money'),
            Column::make('is_active', 'Active', 'boolean'),
        ];
    }

    public function filters(): array
    {
        return ['state_id' => ['All states', (Options::states())()]];
    }

    public function query(): Builder
    {
        return static::$model::query()->with('state.country:id,name')->orderBy('name');
    }
}
