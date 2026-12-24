<?php

namespace App\Admin\Resources;

use App\Admin\Column;
use App\Admin\Field;
use App\Admin\Resource;
use App\Models\Currency;
use App\Models\ExchangeRate;
use Illuminate\Database\Eloquent\Builder;

class ExchangeRateResource extends Resource
{
    public static string $uri = 'settings/exchange-rates';
    public static string $model = ExchangeRate::class;
    public static string $title = 'Exchange Rates';
    public static string $singular = 'Exchange rate';
    public static string $subtitle = 'How many taka one unit of each currency buys, from a date onwards. Purchases, payments and investments use the rate on their date.';
    public static array $search = ['source'];

    public function fields(): array
    {
        return [
            Field::belongsTo('currency_id', 'Currency', fn () => Currency::where('is_base', false)->orderBy('code')->get()->mapWithKeys(fn ($c) => [$c->id => "{$c->code} — {$c->name}"])->all())->required(),
            Field::number('rate', 'Rate (৳ per unit)')->required()->rules(['gt:0']),
            Field::date('effective_date', 'Effective from')->required()->default(now()->toDateString()),
            Field::text('source', 'Source')->help('e.g. Bangladesh Bank, bank quote, agent rate'),
        ];
    }

    public function columns(): array
    {
        return [
            Column::make('currency.code', 'Currency', 'code'),
            Column::make('rate', 'Rate')->value(fn ($rate) => '1 ' . $rate->currency->code . ' = ৳' . rtrim(rtrim(number_format((float) $rate->rate, 6), '0'), '.')),
            Column::make('inverse', 'Per ৳100')->value(fn ($rate) => $rate->currency->symbol . number_format(100 / (float) $rate->rate, 2)),
            Column::make('effective_date', 'From', 'date'),
            Column::make('source', 'Source'),
        ];
    }

    public function filters(): array
    {
        return ['currency_id' => ['All currencies', Currency::where('is_base', false)->pluck('code', 'id')->all()]];
    }

    public function query(): Builder
    {
        return static::$model::query()->with('currency')->orderByDesc('effective_date')->orderByDesc('id');
    }
}
