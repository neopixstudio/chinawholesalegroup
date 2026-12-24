<?php

namespace App\Admin\Resources;

use App\Accounting\CompanyPostings;
use App\Admin\Column;
use App\Admin\Field;
use App\Admin\Resource;
use App\Models\Investment;
use App\Models\Shareholder;
use App\Support\Currencies;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class InvestmentResource extends Resource
{
    public static string $uri = 'company/investments';
    public static string $model = Investment::class;
    public static string $title = 'Investments & Loans';
    public static string $singular = 'Investment';
    public static string $subtitle = 'Money owners and investors put into the business or take out: capital, loans, repayments and withdrawals.';
    public static array $search = ['investor_name', 'reference', 'notes'];

    public function fields(): array
    {
        return [
            Field::select('type', 'Type', Investment::TYPES)->required()->default('capital'),
            Field::belongsTo('shareholder_id', 'Shareholder', fn () => Shareholder::orderBy('name')->pluck('name', 'id')->all()),
            Field::text('investor_name', 'Other investor')->help('If the investor is not a shareholder'),
            Field::money('amount', 'Amount')->required()->rules(['gt:0']),
            Field::select('currency', 'Currency', fn () => Currencies::options())->required()->default('BDT'),
            Field::number('exchange_rate', 'Exchange rate to BDT')->rules(['gt:0'])->help('Leave empty to use the rate on the date'),
            Field::belongsTo('account_id', 'Received into / paid from', Options::moneyAccounts())->required(),
            Field::date('date', 'Date')->required()->default(now()->toDateString()),
            Field::number('interest_rate', 'Interest rate (% a year)')->help('Loans only'),
            Field::date('maturity_date', 'Repay by')->help('Loans only'),
            Field::text('reference', 'Reference'),
            Field::textarea('notes', 'Notes'),
        ];
    }

    public function fill(Model $model, array $data, Request $request): void
    {
        parent::fill($model, $data, $request);

        if (! $model->shareholder_id && blank($model->investor_name)) {
            throw ValidationException::withMessages(['shareholder_id' => 'Choose a shareholder or enter the investor’s name.']);
        }
        $model->exchange_rate = $model->currency === Currencies::base() ? 1 : ((float) ($data['exchange_rate'] ?? 0) ?: Currencies::rate($model->currency, $model->date));
    }

    public function afterSave(Model $model, array $data): void
    {
        CompanyPostings::investment($model->load('shareholder'));
    }

    public function columns(): array
    {
        return [
            Column::make('date', 'Date', 'date'),
            Column::make('investor', 'Investor')->value(fn ($i) => $i->investorName()),
            Column::make('type', 'Type')->value(fn ($i) => Investment::TYPES[$i->type]),
            Column::make('original', 'Amount')->value(fn ($i) => $i->currency . ' ' . number_format((float) $i->amount, 2)),
            Column::make('base', 'In BDT', 'money')->value(fn ($i) => $i->baseAmount()),
            Column::make('terms', 'Terms')->value(fn ($i) => $i->type === 'loan_in' ? trim(($i->interest_rate ? "{$i->interest_rate}% · " : '') . ($i->maturity_date ? 'due ' . $i->maturity_date->format('d M Y') : ''), ' ·') : null),
            Column::make('account.name', 'Account'),
        ];
    }

    public function filters(): array
    {
        return ['type' => ['All types', Investment::TYPES], 'shareholder_id' => ['All investors', Shareholder::orderBy('name')->pluck('name', 'id')->all()]];
    }

    public function query(): Builder
    {
        return static::$model::query()->with(['shareholder:id,name', 'account:id,name'])->latest('date')->latest('id');
    }
}
