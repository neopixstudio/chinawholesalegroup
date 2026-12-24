<?php

namespace App\Admin\Resources;

use App\Accounting\CompanyPostings;
use App\Admin\Column;
use App\Admin\Field;
use App\Admin\Resource;
use App\Models\TaxPayment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class TaxPaymentResource extends Resource
{
    public static string $uri = 'tax/payments';
    public static string $model = TaxPayment::class;
    public static string $title = 'Tax Payments';
    public static string $singular = 'Tax payment';
    public static string $subtitle = 'Payments to NBR: monthly VAT (after setting off input credit), corporate income tax and tax withheld from others.';
    public static array $search = ['period', 'challan_number', 'notes'];

    public const TYPES = ['vat' => 'VAT (Mushak-9.1)', 'income_tax' => 'Corporate income tax', 'withholding' => 'Withholding tax deposited'];

    public function fields(): array
    {
        return [
            Field::select('type', 'Tax', self::TYPES)->required()->default('vat'),
            Field::text('period', 'Period')->help('e.g. 2026-10 for monthly VAT, FY2025-26 for income tax'),
            Field::date('date', 'Paid on')->required()->default(now()->toDateString()),
            Field::money('amount', 'Paid in cash (৳)')->required(),
            Field::money('credit_used', 'Credit set off (৳)')->default(0)->help('VAT: input VAT credit used. Income tax: AIT already paid at import.'),
            Field::belongsTo('paid_from_account_id', 'Paid from', Options::moneyAccounts())->required(),
            Field::text('challan_number', 'Treasury challan no.'),
            Field::textarea('notes', 'Notes'),
        ];
    }

    public function afterSave(Model $model, array $data): void
    {
        CompanyPostings::taxPayment($model);
    }

    public function columns(): array
    {
        return [
            Column::make('date', 'Date', 'date'),
            Column::make('type', 'Tax')->value(fn ($p) => self::TYPES[$p->type]),
            Column::make('period', 'Period'),
            Column::make('amount', 'Cash paid', 'money'),
            Column::make('credit_used', 'Credit used', 'money'),
            Column::make('challan_number', 'Challan', 'code'),
        ];
    }

    public function filters(): array
    {
        return ['type' => ['All taxes', self::TYPES]];
    }

    public function query(): Builder
    {
        return static::$model::query()->latest('date')->latest('id');
    }
}
