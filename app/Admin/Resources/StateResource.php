<?php

namespace App\Admin\Resources;

use App\Admin\Column;
use App\Admin\Field;
use App\Admin\Resource;
use App\Models\State;
use Illuminate\Database\Eloquent\Builder;

class StateResource extends Resource
{
    public static string $uri = 'locations/states';
    public static string $model = State::class;
    public static string $title = 'States';
    public static string $singular = 'State';
    public static string $subtitle = 'States, divisions or provinces within a country';
    public static array $search = ['name', 'code'];

    public function fields(): array
    {
        return [
            Field::belongsTo('country_id', 'Country', Options::countries())->required(),
            Field::text('name', 'Name')->required(),
            Field::text('code', 'Code')->rules(['max:10']),
            Field::boolean('is_active', 'Active')->default(true),
        ];
    }

    public function columns(): array
    {
        return [
            Column::make('name', 'Name'),
            Column::make('code', 'Code', 'code'),
            Column::make('country.name', 'Country'),
            Column::make('cities_count', 'Cities'),
            Column::make('is_active', 'Active', 'boolean'),
        ];
    }

    public function filters(): array
    {
        return ['country_id' => ['All countries', (Options::countries())()]];
    }

    public function query(): Builder
    {
        return static::$model::query()->with('country:id,name')->withCount('cities')->orderBy('name');
    }
}
