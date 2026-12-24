<?php

namespace App\Admin\Resources;

use App\Admin\Column;
use App\Admin\Field;
use App\Admin\Resource;
use App\Models\ShippingCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ShippingCategoryResource extends Resource
{
    public static string $uri = 'shipping/categories';

    public static string $model = ShippingCategory::class;

    public static string $title = 'Shipping Categories';

    public static string $singular = 'Shipping category';

    public static string $subtitle = 'The product categories customers choose on the calculator, e.g. Bags, Shoes, Electronics.';

    public static ?string $slugFrom = 'name';

    public function fields(): array
    {
        return [
            Field::text('name', 'Name')->required(),
            Field::text('slug', 'Slug')->rules(['alpha_dash'])->help('Leave empty to generate from the name'),
            Field::number('sort_order', 'Sort order')->default(0),
            Field::boolean('is_active', 'Active')->default(true),
            Field::textarea('description', 'Description')->help('Optional hint shown under the dropdown, e.g. what the category covers'),
        ];
    }

    public function rules(?Model $model): array
    {
        return ['slug' => ['nullable', 'alpha_dash', 'max:255', 'unique:shipping_categories,slug,'.$model?->id]];
    }

    public function columns(): array
    {
        return [
            Column::make('name', 'Category'),
            Column::make('slug', 'Slug', 'code'),
            Column::make('rates_count', 'Rates', 'number'),
            Column::make('sort_order', 'Order'),
            Column::make('is_active', 'Active', 'boolean'),
        ];
    }

    public function query(): Builder
    {
        return static::$model::query()->withCount('rates')->orderBy('sort_order')->orderBy('name');
    }
}
