<?php

namespace App\Admin\Resources;

use App\Admin\Column;
use App\Admin\Field;
use App\Admin\Resource;
use App\Models\ProductCollection;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ProductCollectionResource extends Resource
{
    public static string $uri = 'product-collections';
    public static string $model = ProductCollection::class;
    public static string $title = 'Product Collections';
    public static string $singular = 'Collection';
    public static string $subtitle = 'Curated sets of products such as "New Arrivals" or "Best Sellers"';
    public static ?string $slugFrom = 'name';

    public function fields(): array
    {
        return [
            Field::text('name', 'Name')->required(),
            Field::text('slug', 'Slug')->help('Leave empty to generate from the name'),
            Field::boolean('is_featured', 'Featured'),
            Field::boolean('is_active', 'Active')->default(true),
            Field::image('image', 'Image'),
            Field::textarea('description', 'Description'),
            Field::many('products', 'Products', Options::products()),
        ];
    }

    public function rules(?Model $model): array
    {
        return ['slug' => ['nullable', 'string', 'max:255', 'unique:product_collections,slug,' . $model?->id]];
    }

    public function columns(): array
    {
        return [
            Column::make('image_url', 'Image', 'image'),
            Column::make('name', 'Name'),
            Column::make('products_count', 'Products'),
            Column::make('is_featured', 'Featured', 'boolean'),
            Column::make('is_active', 'Active', 'boolean'),
        ];
    }

    public function query(): Builder
    {
        return parent::query()->withCount('products');
    }
}
