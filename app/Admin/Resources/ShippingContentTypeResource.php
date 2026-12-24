<?php

namespace App\Admin\Resources;

use App\Admin\Column;
use App\Admin\Field;
use App\Admin\Resource;
use App\Models\ShippingContentType;
use Illuminate\Database\Eloquent\Builder;

class ShippingContentTypeResource extends Resource
{
    public static string $uri = 'shipping/content-types';

    public static string $model = ShippingContentType::class;

    public static string $title = 'Content Types';

    public static string $singular = 'Content type';

    public static string $subtitle = 'What a parcel contains (Regular, Battery, Liquid…). Rates can be limited to one content type.';

    public function fields(): array
    {
        return [
            Field::text('name', 'Name')->required(),
            Field::text('description', 'Short description')->help('e.g. Non Battery & Liquid'),
            Field::number('sort_order', 'Sort order')->default(0),
            Field::boolean('is_default', 'Selected by default'),
            Field::boolean('is_active', 'Active')->default(true),
        ];
    }

    public function columns(): array
    {
        return [
            Column::make('name', 'Content type'),
            Column::make('description', 'Description'),
            Column::make('is_default', 'Default', 'boolean'),
            Column::make('is_active', 'Active', 'boolean'),
        ];
    }

    public function query(): Builder
    {
        return static::$model::query()->orderBy('sort_order')->orderBy('name');
    }
}
