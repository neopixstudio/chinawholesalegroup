<?php

namespace App\Admin\Resources;

use App\Admin\Column;
use App\Admin\Field;
use App\Admin\Resource;
use App\Models\Country;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CountryResource extends Resource
{
    public static string $uri = 'locations/countries';
    public static string $model = Country::class;
    public static string $title = 'Countries';
    public static string $singular = 'Country';
    public static array $search = ['name', 'code'];

    public function fields(): array
    {
        return [
            Field::text('name', 'Name')->required(),
            Field::text('code', 'ISO code')->rules(['max:3'])->help('e.g. BD'),
            Field::text('phone_code', 'Phone code')->help('e.g. +880'),
            Field::select('currency_code', 'Currency', fn () => \App\Support\Currencies::options()),
            Field::boolean('is_market', 'We sell here')->help('Markets the store sells into; orders record the market currency'),
            Field::number('sort_order', 'Sort order')->default(0),
            Field::boolean('is_active', 'Active')->default(true),
        ];
    }

    public function rules(?Model $model): array
    {
        return ['code' => ['nullable', 'string', 'max:3', 'unique:countries,code,' . $model?->id]];
    }

    public function columns(): array
    {
        return [
            Column::make('name', 'Name'),
            Column::make('code', 'Code', 'code'),
            Column::make('phone_code', 'Phone code'),
            Column::make('currency_code', 'Currency', 'code'),
            Column::make('is_market', 'Market', 'boolean'),
            Column::make('states_count', 'States'),
            Column::make('is_active', 'Active', 'boolean'),
        ];
    }

    public function query(): Builder
    {
        return static::$model::query()->withCount('states')->orderBy('sort_order')->orderBy('name');
    }
}
