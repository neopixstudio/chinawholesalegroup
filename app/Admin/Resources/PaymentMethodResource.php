<?php

namespace App\Admin\Resources;

use App\Admin\Column;
use App\Admin\Field;
use App\Admin\Resource;
use App\Models\PaymentMethod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PaymentMethodResource extends Resource
{
    public static string $uri = 'payments/methods';
    public static string $model = PaymentMethod::class;
    public static string $title = 'Payment Methods';
    public static string $singular = 'Payment method';
    public static string $subtitle = 'Ways customers can pay, with instructions shown at checkout';
    public static array $search = ['name', 'code'];

    public function fields(): array
    {
        return [
            Field::text('name', 'Name')->required(),
            Field::text('code', 'Code')->required()->rules(['alpha_dash'])->help('Stored on orders, e.g. "bkash"'),
            Field::text('account_number', 'Account / merchant number'),
            Field::number('fee_percent', 'Fee (%)')->rules(['min:0', 'max:100'])->default(0),
            Field::number('sort_order', 'Sort order')->default(0),
            Field::boolean('is_active', 'Active')->default(true),
            Field::textarea('description', 'Description'),
            Field::textarea('instructions', 'Payment instructions'),
        ];
    }

    public function rules(?Model $model): array
    {
        return ['code' => ['required', 'alpha_dash', 'max:255', 'unique:payment_methods,code,' . $model?->id]];
    }

    public function columns(): array
    {
        return [
            Column::make('name', 'Name'),
            Column::make('code', 'Code', 'code'),
            Column::make('account_number', 'Account'),
            Column::make('fee_percent', 'Fee')->value(fn ($method) => rtrim(rtrim($method->fee_percent, '0'), '.') . '%'),
            Column::make('is_active', 'Active', 'boolean'),
        ];
    }

    public function query(): Builder
    {
        return static::$model::query()->orderBy('sort_order');
    }
}
