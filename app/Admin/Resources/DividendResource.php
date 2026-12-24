<?php

namespace App\Admin\Resources;

use App\Accounting\CompanyPostings;
use App\Admin\Column;
use App\Admin\Field;
use App\Admin\Resource;
use App\Models\Dividend;
use App\Models\Shareholder;
use App\Support\Company;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class DividendResource extends Resource
{
    public static string $uri = 'company/dividends';
    public static string $model = Dividend::class;
    public static string $title = 'Dividends';
    public static string $singular = 'Dividend';
    public static string $subtitle = 'Profit paid out to shareholders by their holding on the record date, with tax withheld at source.';
    public static array $search = ['title'];

    public function fields(): array
    {
        return [
            Field::text('title', 'Title')->required()->help('e.g. Final dividend FY2025-26'),
            Field::money('per_share', 'Dividend per share (৳)')->required()->rules(['gt:0']),
            Field::date('record_date', 'Record date')->required()->default(now()->toDateString())->help('Holdings on this date decide who is paid'),
            Field::date('declared_at', 'Declared on')->required()->default(now()->toDateString()),
            Field::belongsTo('paid_from_account_id', 'Pay from', Options::moneyAccounts())->default(\App\Models\Account::idFor(\App\Models\Account::BANK))
                ->help('The account the payout leaves when you mark it paid'),
            Field::number('withholding_percent', 'Tax withheld (%)')->default((float) Company::get('tax_dividend_withholding'))->rules(['min:0', 'max:100']),
            Field::textarea('notes', 'Notes'),
        ];
    }

    public function fill(Model $model, array $data, Request $request): void
    {
        parent::fill($model, $data, $request);

        $allocations = Shareholder::get()->map(function ($holder) use ($model) {
            $shares = $holder->sharesHeld($model->record_date);
            $gross = round($shares * (float) $model->per_share, 2);
            $tax = round($gross * (float) $model->withholding_percent / 100, 2);

            return ['shareholder_id' => $holder->id, 'name' => $holder->name, 'shares' => $shares, 'gross' => $gross, 'tax' => $tax, 'net' => round($gross - $tax, 2)];
        })->where('shares', '>', 0)->values()->all();

        if (! $allocations) {
            throw ValidationException::withMessages(['record_date' => 'No shareholder held shares on the record date.']);
        }
        $model->allocations = $allocations;
        $model->status ??= 'declared';
    }

    public function afterSave(Model $model, array $data): void
    {
        CompanyPostings::dividend($model);
    }

    public function editable(Model $model): bool
    {
        return $model->status === 'declared';
    }

    public function actions(): array
    {
        return ['pay' => ['Mark paid', 'Record that the dividend was paid to shareholders from the chosen account?']];
    }

    public function actionsFor(Model $model): array
    {
        return $model->status === 'declared' ? ['pay'] : [];
    }

    public function runAction(string $action, Model $model): string
    {
        $model->update([
            'status' => 'paid',
            'paid_at' => now()->toDateString(),
            'paid_from_account_id' => $model->paid_from_account_id ?: \App\Models\Account::idFor(\App\Models\Account::BANK),
        ]);
        CompanyPostings::dividend($model);

        return "{$model->title} marked as paid.";
    }

    public function columns(): array
    {
        return [
            Column::make('title', 'Dividend'),
            Column::make('record_date', 'Record date', 'date'),
            Column::make('per_share', 'Per share', 'money'),
            Column::make('gross', 'Gross', 'money')->value(fn ($d) => round(collect($d->allocations)->sum('gross'), 2)),
            Column::make('tax', 'Tax withheld', 'money')->value(fn ($d) => round(collect($d->allocations)->sum('tax'), 2)),
            Column::make('split', 'Paid to', 'list')->value(fn ($d) => collect($d->allocations)->map(fn ($a) => "{$a['name']} ৳" . number_format($a['net']))->all()),
            Column::make('paidFrom.name', 'Pay from'),
            Column::make('status', 'Status', 'badge'),
        ];
    }
}
