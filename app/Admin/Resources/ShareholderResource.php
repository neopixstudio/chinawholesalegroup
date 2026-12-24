<?php

namespace App\Admin\Resources;

use App\Admin\Column;
use App\Admin\Field;
use App\Admin\Resource;
use App\Models\Shareholder;
use App\Models\ShareTransaction;
use Illuminate\Database\Eloquent\Model;

class ShareholderResource extends Resource
{
    public static string $uri = 'company/shareholders';
    public static string $model = Shareholder::class;
    public static string $title = 'Shareholders';
    public static string $singular = 'Shareholder';
    public static string $subtitle = 'Owners of the company and their holdings. Record shares under Share register.';
    public static array $search = ['name', 'email', 'phone', 'national_id'];

    public function fields(): array
    {
        return [
            Field::text('name', 'Name')->required(),
            Field::select('type', 'Type', ['individual' => 'Individual', 'company' => 'Company'])->required()->default('individual'),
            Field::text('national_id', 'NID / passport / registration no.'),
            Field::text('tin', 'TIN'),
            Field::email('email', 'Email'),
            Field::text('phone', 'Phone'),
            Field::boolean('is_director', 'Director'),
            Field::text('designation', 'Designation')->help('e.g. Managing Director, Chairman'),
            Field::date('joined_at', 'Shareholder since'),
            Field::boolean('is_active', 'Active')->default(true),
            Field::textarea('address', 'Address'),
            Field::textarea('notes', 'Notes'),
        ];
    }

    public function deletable(Model $model): bool
    {
        return $model->shareTransactions()->doesntExist() && $model->investments()->doesntExist()
            && ShareTransaction::where('counterparty_id', $model->id)->doesntExist();
    }

    public function columns(): array
    {
        $total = max(1, $this->issuedShares());

        return [
            Column::make('name', 'Name'),
            Column::make('designation', 'Role')->value(fn ($s) => $s->is_director ? ($s->designation ?: 'Director') : ($s->designation ?: 'Shareholder')),
            Column::make('shares', 'Shares', 'number')->value(fn ($s) => $s->sharesHeld()),
            Column::make('ownership', 'Ownership')->value(fn ($s) => round($s->sharesHeld() / $total * 100, 2) . '%'),
            Column::make('invested', 'Invested', 'money')->value(fn ($s) => round(
                $s->investments->where('type', 'capital')->sum(fn ($i) => $i->baseAmount())
                - $s->investments->where('type', 'withdrawal')->sum(fn ($i) => $i->baseAmount())
                + $s->shareTransactions->where('type', 'issue')->sum(fn ($t) => $t->shares * (float) $t->price_per_share), 2)),
            Column::make('loans', 'Loans outstanding', 'money')->value(fn ($s) => round(
                $s->investments->where('type', 'loan_in')->sum(fn ($i) => $i->baseAmount())
                - $s->investments->where('type', 'loan_repayment')->sum(fn ($i) => $i->baseAmount()), 2)),
            Column::make('is_active', 'Active', 'boolean'),
        ];
    }

    public function query(): \Illuminate\Database\Eloquent\Builder
    {
        return static::$model::query()->with(['investments', 'shareTransactions'])->orderByDesc('is_director')->orderBy('name');
    }

    private function issuedShares(): int
    {
        return (int) ShareTransaction::where('type', 'issue')->sum('shares') - (int) ShareTransaction::where('type', 'buyback')->sum('shares');
    }
}
