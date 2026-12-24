<?php

namespace App\Admin\Resources;

use App\Admin\Column;
use App\Admin\Field;
use App\Admin\Resource;
use App\Models\ProductLabel;
use Illuminate\Database\Eloquent\Builder;

class ProductLabelResource extends Resource
{
    public static string $uri = 'product-labels';
    public static string $model = ProductLabel::class;
    public static string $title = 'Product Labels';
    public static string $singular = 'Label';
    public static string $subtitle = 'Badges such as "Hot" or "New" shown on product cards';

    public function fields(): array
    {
        return [
            Field::text('name', 'Name')->required(),
            Field::boolean('is_active', 'Active')->default(true),
            Field::color('color', 'Background color')->required()->default('#0d9488'),
            Field::color('text_color', 'Text color')->required()->default('#ffffff'),
            Field::many('products', 'Products', Options::products()),
        ];
    }

    public function columns(): array
    {
        return [
            Column::make('name', 'Label', 'label')->value(fn ($label) => [
                'text' => $label->name, 'color' => $label->color, 'text_color' => $label->text_color,
            ]),
            Column::make('products_count', 'Products'),
            Column::make('is_active', 'Active', 'boolean'),
        ];
    }

    public function query(): Builder
    {
        return parent::query()->withCount('products');
    }
}
