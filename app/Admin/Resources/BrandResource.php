<?php

namespace App\Admin\Resources;

use App\Admin\Column;
use App\Admin\Field;
use App\Admin\Resource;
use App\Models\Brand;
use Illuminate\Database\Eloquent\Builder;

class BrandResource extends Resource
{
    public static string $uri = 'brands';
    public static string $model = Brand::class;
    public static string $title = 'Brands';
    public static string $singular = 'Brand';
    public static string $subtitle = 'Manage product brands and the products that belong to them';
    public static ?string $slugFrom = 'name';

    public function fields(): array
    {
        return [
            Field::text('name', 'Name')->required(),
            Field::text('slug', 'Slug')->help('Leave empty to generate from the name'),
            Field::url('website', 'Website'),
            Field::boolean('is_featured', 'Featured'),
            Field::boolean('is_active', 'Active')->default(true),
            Field::image('logo', 'Logo'),
            Field::textarea('description', 'Description'),
            Field::many('products', 'Products', Options::products()),
        ];
    }

    public function rules(?\Illuminate\Database\Eloquent\Model $model): array
    {
        return ['slug' => ['nullable', 'string', 'max:255', 'unique:brands,slug,' . $model?->id]];
    }

    public function columns(): array
    {
        return [
            Column::make('logo_url', 'Logo', 'image'),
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
