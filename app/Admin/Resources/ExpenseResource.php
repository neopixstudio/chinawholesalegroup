<?php

namespace App\Admin\Resources;

use App\Accounting\Ledger;
use App\Admin\Column;
use App\Admin\Field;
use App\Admin\Resource;
use App\Models\Expense;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ExpenseResource extends Resource
{
    public static string $uri = 'accounting/expenses';
    public static string $model = Expense::class;
    public static string $title = 'Expenses';
    public static string $singular = 'Expense';
    public static string $subtitle = 'Running costs such as courier fees, rent and advertising. Each expense is posted to the books.';
    public static array $search = ['payee', 'reference', 'notes'];

    public function fields(): array
    {
        return [
            Field::date('date', 'Date')->required()->default(now()->toDateString()),
            Field::money('amount', 'Amount (৳)')->required()->rules(['gt:0']),
            Field::belongsTo('account_id', 'Expense category', Options::accounts(['expense']))->required(),
            Field::belongsTo('paid_from_account_id', 'Paid from', Options::moneyAccounts())->required(),
            Field::text('payee', 'Paid to'),
            Field::text('reference', 'Receipt / reference no.'),
            Field::file('receipt', 'Receipt', ['pdf', 'jpg', 'jpeg', 'png', 'webp'])->help('A photo or PDF, up to 10 MB. Only staff with access to accounting can open it.'),
            Field::textarea('notes', 'Notes'),
        ];
    }

    public function afterSave(Model $model, array $data): void
    {
        Ledger::clear($model, 'expense');
        Ledger::post('expense', 'Expense: ' . $model->account->name . ($model->payee ? " — {$model->payee}" : ''), [
            [$model->account_id, (float) $model->amount, 0],
            [$model->paid_from_account_id, 0, (float) $model->amount],
        ], $model, $model->date);
    }

    public function columns(): array
    {
        return [
            Column::make('date', 'Date', 'date'),
            Column::make('account.name', 'Category'),
            Column::make('payee', 'Paid to'),
            Column::make('paidFrom.name', 'Paid from'),
            Column::make('reference', 'Reference'),
            Column::make('receipt', 'Receipt', 'link')->value(fn (Expense $expense) => $expense->receipt ? ['text' => 'View', 'url' => $expense->receipt_url] : null),
            Column::make('amount', 'Amount', 'money'),
        ];
    }

    public function filters(): array
    {
        return ['account_id' => ['All categories', (Options::accounts(['expense']))()]];
    }

    public function query(): Builder
    {
        return static::$model::query()->with(['account:id,name', 'paidFrom:id,name'])->latest('date')->latest('id');
    }
}
