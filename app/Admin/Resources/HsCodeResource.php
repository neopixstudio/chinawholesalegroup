<?php

namespace App\Admin\Resources;

use App\Admin\Column;
use App\Admin\Field;
use App\Admin\Resource;
use App\Models\HsCode;
use Illuminate\Database\Eloquent\Model;

class HsCodeResource extends Resource
{
    public static string $uri = 'tax/hs-codes';
    public static string $model = HsCode::class;
    public static string $title = 'HS Codes & Duty Rates';
    public static string $singular = 'HS code';
    public static string $subtitle = 'Import duty rates by tariff code, from the Bangladesh Customs tariff schedule. Used to work out duties on a Bill of Entry.';
    public static array $search = ['code', 'description'];

    public function fields(): array
    {
        return [
            Field::text('code', 'HS code')->required()->help('e.g. 8517.62.00'),
            Field::text('description', 'Description')->required()->wide(),
            Field::number('customs_duty', 'Customs duty, CD (%)')->default(0),
            Field::number('regulatory_duty', 'Regulatory duty, RD (%)')->default(0),
            Field::number('supplementary_duty', 'Supplementary duty, SD (%)')->default(0),
            Field::number('vat', 'VAT (%)')->default(15),
            Field::number('advance_income_tax', 'Advance income tax, AIT (%)')->default(5),
            Field::number('advance_tax', 'Advance tax, AT (%)')->default(5),
        ];
    }

    public function rules(?Model $model): array
    {
        return ['code' => ['required', 'string', 'max:20', 'unique:hs_codes,code,' . $model?->id]];
    }

    public function columns(): array
    {
        return [
            Column::make('code', 'HS code', 'code'),
            Column::make('description', 'Description'),
            Column::make('rates', 'CD / RD / SD / VAT / AIT / AT')->value(fn ($h) => collect([$h->customs_duty, $h->regulatory_duty, $h->supplementary_duty, $h->vat, $h->advance_income_tax, $h->advance_tax])
                ->map(fn ($r) => rtrim(rtrim(number_format((float) $r, 2), '0'), '.') . '%')->implode(' / ')),
            Column::make('total', 'Total incidence')->value(fn ($h) => \App\Support\ImportDuty::incidence($h) . '%'),
        ];
    }
}
