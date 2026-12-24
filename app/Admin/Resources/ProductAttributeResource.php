<?php

namespace App\Admin\Resources;

use App\Admin\Column;
use App\Admin\Field;
use App\Admin\Resource;
use App\Models\ProductAttribute;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ProductAttributeResource extends Resource
{
    public static string $uri = 'product-attributes';
    public static string $model = ProductAttribute::class;
    public static string $title = 'Product Attributes';
    public static string $singular = 'Attribute';
    public static string $subtitle = 'Variant attributes such as Color or Size and their values';
    public static ?string $slugFrom = 'name';

    public const LAYOUTS = ['dropdown' => 'Dropdown', 'swatch' => 'Color swatch', 'text' => 'Text buttons'];

    public function fields(): array
    {
        return [
            Field::text('name', 'Name')->required(),
            Field::text('slug', 'Slug')->help('Leave empty to generate from the name'),
            Field::select('display_layout', 'Display layout', self::LAYOUTS)->required()->default('dropdown'),
            Field::number('sort_order', 'Sort order')->default(0),
            Field::boolean('is_searchable', 'Use as search filter')->default(true),
            Field::boolean('is_comparable', 'Show in comparison')->default(true),
            Field::repeater('values', 'Values', [
                Field::text('title', 'Value')->required(),
                Field::color('color', 'Color'),
            ]),
        ];
    }

    public function rules(?Model $model): array
    {
        return [
            'slug' => ['nullable', 'string', 'max:255', 'unique:product_attributes,slug,' . $model?->id],
            'values.*.title' => ['required', 'string', 'max:255'],
        ];
    }

    public function columns(): array
    {
        return [
            Column::make('name', 'Name'),
            Column::make('display_layout', 'Layout')->value(fn ($attribute) => self::LAYOUTS[$attribute->display_layout] ?? $attribute->display_layout),
            Column::make('values', 'Values', 'list')->value(fn ($attribute) => collect($attribute->values)->pluck('title')->all()),
            Column::make('is_searchable', 'Searchable', 'boolean'),
            Column::make('sort_order', 'Sort'),
        ];
    }

    public function query(): Builder
    {
        return static::$model::query()->orderBy('sort_order')->orderBy('name');
    }
}
