<?php

namespace App\Admin\Resources;

use App\Admin\Column;
use App\Admin\Field;
use App\Admin\Resource;
use App\Models\JournalEntry;
use App\Models\Order;
use App\Support\DocumentNumber;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class JournalEntryResource extends Resource
{
    public static string $uri = 'accounting/journal';
    public static string $model = JournalEntry::class;
    public static string $title = 'Journal Entries';
    public static string $singular = 'Journal entry';
    public static string $subtitle = 'Every posting in the books. Entries made by sales, purchases and payments are read-only; add manual entries for anything else.';
    public static array $search = ['number', 'description'];

    public function fields(): array
    {
        return [
            Field::date('date', 'Date')->required()->default(now()->toDateString()),
            Field::text('description', 'Description')->required(),
            Field::repeater('lines', 'Lines', [
                Field::belongsTo('account_id', 'Account', Options::accounts())->required(),
                Field::money('debit', 'Debit'),
                Field::money('credit', 'Credit'),
                Field::text('memo', 'Memo'),
            ])->help('Total debits must equal total credits.'),
        ];
    }

    public function rules(?Model $model): array
    {
        return [
            'lines' => ['required', 'array', 'min:2'],
            'lines.*.account_id' => ['required', 'exists:accounts,id'],
            'lines.*.debit' => ['nullable', 'numeric', 'min:0'],
            'lines.*.credit' => ['nullable', 'numeric', 'min:0'],
            'lines.*.memo' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function fill(Model $model, array $data, Request $request): void
    {
        $lines = collect($data['lines'] ?? []);
        $debits = round($lines->sum(fn ($l) => (float) ($l['debit'] ?? 0)), 2);
        $credits = round($lines->sum(fn ($l) => (float) ($l['credit'] ?? 0)), 2);

        if ($debits <= 0 || $debits !== $credits) {
            throw ValidationException::withMessages(['lines' => "Debits (৳{$debits}) and credits (৳{$credits}) must be equal and above zero."]);
        }

        $model->date = $data['date'];
        $model->description = $data['description'];
        $model->source = 'manual';
        $model->number ??= DocumentNumber::next('JE', JournalEntry::class);
    }

    public function afterSave(Model $model, array $data): void
    {
        $model->lines()->delete();
        $model->lines()->createMany(collect($data['lines'])->map(fn ($line) => [
            'account_id' => $line['account_id'],
            'debit' => (float) ($line['debit'] ?? 0),
            'credit' => (float) ($line['credit'] ?? 0),
            'memo' => $line['memo'] ?? null,
        ])->filter(fn ($line) => $line['debit'] > 0 || $line['credit'] > 0)->values()->all());
    }

    public function formValues(Model $model): array
    {
        return [
            'date' => $model->date->toDateString(),
            'description' => $model->description,
            'lines' => $model->lines->map(fn ($line) => [
                'account_id' => $line->account_id, 'debit' => $line->debit, 'credit' => $line->credit, 'memo' => $line->memo,
            ])->all(),
        ];
    }

    public function editable(Model $model): bool
    {
        return $model->source === 'manual';
    }

    public function deletable(Model $model): bool
    {
        return $model->source === 'manual';
    }

    public function columns(): array
    {
        return [
            Column::make('number', 'Entry', 'code'),
            Column::make('date', 'Date', 'date'),
            Column::make('description', 'Description'),
            Column::make('order', 'Order', 'link')->value(fn ($entry) => match (true) {
                $entry->reference_type !== (new Order)->getMorphClass() => null,
                $entry->order !== null => ['url' => "/admin/invoices/{$entry->order->id}", 'text' => $entry->order->order_number],
                default => ['url' => null, 'text' => 'Deleted order'],
            }),
            Column::make('source', 'Source', 'badge')->value(fn ($entry) => strtolower(JournalEntry::SOURCES[$entry->source] ?? $entry->source)),
            Column::make('accounts', 'Accounts', 'list')->value(fn ($entry) => $entry->lines->map(
                fn ($line) => $line->account->name . ' ' . ($line->debit > 0 ? 'Dr ' . number_format($line->debit) : 'Cr ' . number_format($line->credit))
            )->all()),
            Column::make('amount', 'Amount', 'money')->value(fn ($entry) => (float) $entry->lines->sum('debit')),
        ];
    }

    public function filters(): array
    {
        return ['source' => ['All sources', JournalEntry::SOURCES]];
    }

    public function query(): Builder
    {
        return static::$model::query()->with(['lines.account:id,code,name', 'order:id,order_number'])->latest('date')->latest('id');
    }
}
