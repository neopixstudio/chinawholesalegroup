<?php

namespace App\Admin\Resources;

use App\Admin\Column;
use App\Admin\Field;
use App\Admin\Resource;
use App\Models\ProductTag;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ProductTagResource extends Resource
{
    public static string $uri = 'product-tags';
    public static string $model = ProductTag::class;
    public static string $title = 'Product Tags';
    public static string $singular = 'Tag';
    public static string $subtitle = 'Group products with searchable keywords';
    public static ?string $slugFrom = 'name';

    public function fields(): array
    {
        return [
            Field::text('name', 'Name')->required(),
            Field::text('slug', 'Slug')->help('Leave empty to generate from the name'),
            Field::textarea('description', 'Description'),
            Field::many('products', 'Products', Options::products()),
        ];
    }

    public function rules(?Model $model): array
    {
        return ['slug' => ['nullable', 'string', 'max:255', 'unique:product_tags,slug,' . $model?->id]];
    }

    public function columns(): array
    {
        return [
            Column::make('name', 'Name'),
            Column::make('slug', 'Slug'),
            Column::make('products_count', 'Products'),
            Column::make('created_at', 'Created', 'date'),
        ];
    }

    public function query(): Builder
    {
        return parent::query()->withCount('products');
    }
}
