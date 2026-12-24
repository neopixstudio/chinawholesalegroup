<?php

namespace App\Admin\Resources;

use App\Admin\Column;
use App\Admin\Field;
use App\Admin\Resource;
use App\Models\SpecTable;
use Illuminate\Database\Eloquent\Builder;

class SpecTableResource extends Resource
{
    public static string $uri = 'specification-tables';
    public static string $model = SpecTable::class;
    public static string $title = 'Specification Tables';
    public static string $singular = 'Table';
    public static string $subtitle = 'Templates that combine groups into a full specification sheet';

    public function fields(): array
    {
        return [
            Field::text('name', 'Name')->required(),
            Field::textarea('description', 'Description'),
            Field::many('specGroups', 'Groups', Options::specGroups()),
        ];
    }

    public function columns(): array
    {
        return [
            Column::make('name', 'Name'),
            Column::make('groups', 'Groups', 'list')->value(fn ($table) => $table->specGroups->pluck('name')->all()),
            Column::make('created_at', 'Created', 'date'),
        ];
    }

    public function query(): Builder
    {
        return parent::query()->with('specGroups');
    }
}
