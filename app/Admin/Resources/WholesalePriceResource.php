<?php

namespace App\Admin\Resources;

use App\Admin\Column;
use App\Admin\Field;
use App\Admin\Resource;
use App\Models\WholesalePrice;
use Illuminate\Database\Eloquent\Builder;

class WholesalePriceResource extends Resource
{
    public static string $uri = 'wholesale/products';
    public static string $model = WholesalePrice::class;
    public static string $title = 'Wholesale Products';
    public static string $singular = 'Wholesale price';
    public static string $subtitle = 'Tiered bulk prices for individual products';
    public static array $search = [];

    public function fields(): array
    {
        return [
            Field::belongsTo('product_id', 'Product', Options::products())->required()->wide(),
            Field::belongsTo('customer_group_id', 'Customer group', Options::customerGroups())->help('Leave empty for all wholesale customers'),
            Field::number('min_quantity', 'Minimum quantity')->required()->rules(['integer', 'min:1'])->default(1),
            Field::money('price', 'Unit price (৳)')->required(),
        ];
    }

    public function columns(): array
    {
        return [
            Column::make('product.title', 'Product'),
            Column::make('product.base_price', 'Retail price', 'money'),
            Column::make('price', 'Wholesale price', 'money'),
            Column::make('min_quantity', 'Min qty'),
            Column::make('group', 'Customer group')->value(fn ($price) => $price->customerGroup?->name ?? 'All'),
        ];
    }

    public function filters(): array
    {
        return ['product_id' => ['All products', (Options::products())()]];
    }

    public function query(): Builder
    {
        return static::$model::query()->with(['product:id,title,base_price', 'customerGroup:id,name'])->orderBy('product_id')->orderBy('min_quantity');
    }
}
