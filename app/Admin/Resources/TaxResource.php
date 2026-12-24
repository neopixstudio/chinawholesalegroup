<?php

namespace App\Admin\Resources;

use App\Admin\Column;
use App\Admin\Field;
use App\Admin\Resource;
use App\Models\Tax;
use Illuminate\Database\Eloquent\Builder;

class TaxResource extends Resource
{
    public static string $uri = 'taxes';
    public static string $model = Tax::class;
    public static string $title = 'Taxes';
    public static string $singular = 'Tax';
    public static string $subtitle = 'Only the active default rate is charged at checkout and posted to VAT Payable. Not registered for VAT? Add a default rate of 0%.';

    public function fields(): array
    {
        return [
            Field::text('name', 'Name')->required(),
            Field::number('percentage', 'Rate (%)')->required()->rules(['min:0', 'max:100']),
            Field::number('priority', 'Priority')->default(0),
            Field::boolean('is_default', 'Default tax (used at checkout)'),
            Field::boolean('is_active', 'Active')->default(true),
        ];
    }

    public function columns(): array
    {
        return [
            Column::make('name', 'Name'),
            Column::make('percentage', 'Rate')->value(fn ($tax) => rtrim(rtrim($tax->percentage, '0'), '.') . '%'),
            Column::make('priority', 'Priority'),
            Column::make('is_default', 'Default', 'boolean'),
            Column::make('is_active', 'Active', 'boolean'),
        ];
    }

    public function query(): Builder
    {
        return static::$model::query()->orderByDesc('is_default')->orderBy('priority');
    }
}
