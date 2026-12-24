<?php

namespace App\Admin\Resources;

use App\Admin\Column;
use App\Admin\Field;
use App\Admin\Resource;
use App\Models\Account;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class AccountResource extends Resource
{
    public static string $uri = 'accounting/accounts';
    public static string $model = Account::class;
    public static string $title = 'Chart of Accounts';
    public static string $singular = 'Account';
    public static string $subtitle = 'The accounts every transaction is recorded in. System accounts are used by automatic postings and cannot be deleted.';
    public static array $search = ['code', 'name'];

    public function fields(): array
    {
        return [
            Field::text('code', 'Code')->required()->rules(['max:20'])->help('e.g. 6600. Numbering follows the type: 1 assets, 2 liabilities, 3 equity, 4 income, 5–6 expenses'),
            Field::text('name', 'Name')->required(),
            Field::select('type', 'Type', Account::TYPES)->required(),
            Field::boolean('is_active', 'Active')->default(true),
            Field::textarea('description', 'Description'),
        ];
    }

    public function rules(?Model $model): array
    {
        $rules = ['code' => ['required', 'string', 'max:20', 'unique:accounts,code,' . $model?->id]];

        // Automatic postings rely on system accounts keeping their code and type.
        if ($model?->is_system) {
            $rules['code'][] = 'in:' . $model->code;
            $rules['type'] = ['required', 'in:' . $model->type];
        }

        return $rules;
    }

    public function deletable(Model $model): bool
    {
        return ! $model->is_system && ! $model->lines()->exists();
    }

    public function columns(): array
    {
        return [
            Column::make('code', 'Code', 'code'),
            Column::make('name', 'Name'),
            Column::make('type', 'Type')->value(fn ($account) => Account::TYPES[$account->type]),
            Column::make('balance', 'Balance', 'money')->value(function ($account) {
                $net = (float) $account->debits - (float) $account->credits;

                return round($account->isDebitNormal() ? $net : -$net, 2);
            }),
            Column::make('is_system', 'System', 'boolean'),
            Column::make('is_active', 'Active', 'boolean'),
        ];
    }

    public function filters(): array
    {
        return ['type' => ['All types', Account::TYPES]];
    }

    public function query(): Builder
    {
        return static::$model::query()->withSum('lines as debits', 'debit')->withSum('lines as credits', 'credit')->orderBy('code');
    }
}
