<?php

namespace App\Admin\Resources;

use App\Admin\Column;
use App\Admin\Field;
use App\Admin\Resource;
use App\Models\Currency;
use App\Support\Currencies;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CurrencyResource extends Resource
{
    public static string $uri = 'settings/currencies';
    public static string $model = Currency::class;
    public static string $title = 'Currencies';
    public static string $singular = 'Currency';
    public static string $subtitle = 'Currencies you buy and sell in. BDT is the base currency the books are kept in.';
    public static array $search = ['code', 'name'];

    public function fields(): array
    {
        return [
            Field::text('code', 'ISO code')->required()->rules(['size:3', 'alpha'])->help('e.g. CNY, USD, INR'),
            Field::text('name', 'Name')->required(),
            Field::text('symbol', 'Symbol')->required()->rules(['max:8']),
            Field::number('decimals', 'Decimal places')->default(2)->rules(['integer', 'between:0,4']),
            Field::boolean('is_active', 'Active')->default(true),
        ];
    }

    public function rules(?Model $model): array
    {
        return ['code' => ['required', 'size:3', 'alpha', 'unique:currencies,code,' . $model?->id]];
    }

    public function fill(Model $model, array $data, \Illuminate\Http\Request $request): void
    {
        parent::fill($model, $data, $request);
        $model->code = strtoupper($model->code);
    }

    public function deletable(Model $model): bool
    {
        return ! $model->is_base;
    }

    public function columns(): array
    {
        return [
            Column::make('code', 'Code', 'code'),
            Column::make('name', 'Name'),
            Column::make('symbol', 'Symbol'),
            Column::make('rate', 'Latest rate to BDT')->value(function ($currency) {
                if ($currency->is_base) {
                    return 'Base currency';
                }
                $latest = $currency->rates->first();

                return $latest ? '1 ' . $currency->code . ' = ৳' . rtrim(rtrim(number_format((float) $latest->rate, 6), '0'), '.') . ' (' . $latest->effective_date->format('d M Y') . ')' : 'No rate yet';
            }),
            Column::make('is_active', 'Active', 'boolean'),
        ];
    }

    public function query(): Builder
    {
        return static::$model::query()->with(['rates' => fn ($q) => $q->orderByDesc('effective_date')->orderByDesc('id')])->orderByDesc('is_base')->orderBy('code');
    }
}
