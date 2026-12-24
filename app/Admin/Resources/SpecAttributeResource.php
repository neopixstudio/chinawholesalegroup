<?php

namespace App\Admin\Resources;

use App\Admin\Column;
use App\Admin\Field;
use App\Admin\Resource;
use App\Models\SpecAttribute;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class SpecAttributeResource extends Resource
{
    public static string $uri = 'specification-attributes';
    public static string $model = SpecAttribute::class;
    public static string $title = 'Specification Attributes';
    public static string $singular = 'Attribute';
    public static string $subtitle = 'Rows within a specification group, such as "Screen size"';

    public function fields(): array
    {
        return [
            Field::belongsTo('spec_group_id', 'Group', Options::specGroups())->required(),
            Field::text('name', 'Name')->required(),
            Field::select('type', 'Field type', Options::FIELD_TYPES)->required()->default('text'),
            Field::text('default_value', 'Default value'),
            Field::repeater('options', 'Choices', [Field::text('value', 'Value')->required()])
                ->help('Only used by dropdown, radio and checkbox types'),
        ];
    }

    public function rules(?Model $model): array
    {
        return ['options.*.value' => ['required', 'string', 'max:255']];
    }

    public function columns(): array
    {
        return [
            Column::make('name', 'Name'),
            Column::make('specGroup.name', 'Group'),
            Column::make('type', 'Type')->value(fn ($attribute) => Options::FIELD_TYPES[$attribute->type] ?? $attribute->type),
            Column::make('default_value', 'Default'),
        ];
    }

    public function filters(): array
    {
        return ['spec_group_id' => ['All groups', (Options::specGroups())()]];
    }

    public function query(): Builder
    {
        return parent::query()->with('specGroup');
    }
}
