<?php

namespace App\Admin\Resources;

use App\Admin\Column;
use App\Admin\Field;
use App\Admin\Resource;
use App\Models\SpecGroup;
use Illuminate\Database\Eloquent\Builder;

class SpecGroupResource extends Resource
{
    public static string $uri = 'specification-groups';
    public static string $model = SpecGroup::class;
    public static string $title = 'Specification Groups';
    public static string $singular = 'Group';
    public static string $subtitle = 'Sections of a specification sheet, such as "Display" or "Battery"';

    public function fields(): array
    {
        return [
            Field::text('name', 'Name')->required(),
            Field::textarea('description', 'Description'),
        ];
    }

    public function columns(): array
    {
        return [
            Column::make('name', 'Name'),
            Column::make('description', 'Description'),
            Column::make('spec_attributes_count', 'Attributes'),
            Column::make('created_at', 'Created', 'date'),
        ];
    }

    public function query(): Builder
    {
        return parent::query()->withCount('specAttributes');
    }
}
