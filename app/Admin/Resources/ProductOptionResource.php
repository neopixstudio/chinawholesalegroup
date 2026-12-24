<?php

namespace App\Admin\Resources;

use App\Admin\Column;
use App\Admin\Field;
use App\Admin\Resource;
use App\Models\ProductOption;
use Illuminate\Database\Eloquent\Model;

class ProductOptionResource extends Resource
{
    public static string $uri = 'product-options';
    public static string $model = ProductOption::class;
    public static string $title = 'Product Options';
    public static string $singular = 'Option';
    public static string $subtitle = 'Extra choices customers can pick, such as gift wrap or engraving, with price adjustments';

    public function fields(): array
    {
        return [
            Field::text('name', 'Name')->required(),
            Field::select('type', 'Type', Options::FIELD_TYPES)->required()->default('select'),
            Field::boolean('is_required', 'Required'),
            Field::repeater('values', 'Values', [
                Field::text('label', 'Label')->required(),
                Field::money('price', 'Price adjustment'),
                Field::select('price_type', 'Price type', ['fixed' => 'Fixed (৳)', 'percent' => 'Percent (%)']),
            ]),
        ];
    }

    public function rules(?Model $model): array
    {
        return [
            'values.*.label' => ['required', 'string', 'max:255'],
            'values.*.price' => ['nullable', 'numeric', 'min:0'],
            'values.*.price_type' => ['nullable', 'in:fixed,percent'],
        ];
    }

    public function columns(): array
    {
        return [
            Column::make('name', 'Name'),
            Column::make('type', 'Type')->value(fn ($option) => Options::FIELD_TYPES[$option->type] ?? $option->type),
            Column::make('values', 'Values', 'list')->value(fn ($option) => collect($option->values)->pluck('label')->all()),
            Column::make('is_required', 'Required', 'boolean'),
        ];
    }
}
