<?php

namespace App\Admin\Resources;

use App\Accounting\CompanyPostings;
use App\Admin\Column;
use App\Admin\Field;
use App\Admin\Resource;
use App\Models\TaxRebate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class TaxRebateResource extends Resource
{
    public static string $uri = 'tax/rebates';
    public static string $model = TaxRebate::class;
    public static string $title = 'Rebates & Incentives';
    public static string $singular = 'Rebate';
    public static string $subtitle = 'VAT refunds, duty drawback on re-exported goods and export incentives — tracked from claim to receipt.';
    public static array $search = ['reference', 'notes'];

    public const TYPES = ['vat_refund' => 'VAT refund', 'duty_drawback' => 'Duty drawback', 'export_incentive' => 'Export incentive / cash subsidy', 'other' => 'Other rebate'];
    public const STATUSES = ['claimed' => 'Claimed', 'approved' => 'Approved', 'received' => 'Received', 'rejected' => 'Rejected'];

    public function fields(): array
    {
        return [
            Field::select('type', 'Type', self::TYPES)->required()->default('vat_refund'),
            Field::text('reference', 'Claim reference'),
            Field::date('claimed_at', 'Claimed on')->required()->default(now()->toDateString()),
            Field::money('amount', 'Amount (৳)')->required()->rules(['gt:0']),
            Field::select('status', 'Status', self::STATUSES)->required()->default('claimed'),
            Field::date('received_at', 'Received on'),
            Field::belongsTo('received_into_account_id', 'Received into', Options::moneyAccounts()),
            Field::textarea('notes', 'Notes'),
        ];
    }

    public function fill(Model $model, array $data, Request $request): void
    {
        parent::fill($model, $data, $request);
        if ($model->status === 'received' && ! $model->received_into_account_id) {
            throw ValidationException::withMessages(['received_into_account_id' => 'Choose the account the money arrived in.']);
        }
    }

    public function afterSave(Model $model, array $data): void
    {
        CompanyPostings::rebate($model);
    }

    public function columns(): array
    {
        return [
            Column::make('claimed_at', 'Claimed', 'date'),
            Column::make('type', 'Type')->value(fn ($r) => self::TYPES[$r->type]),
            Column::make('reference', 'Reference'),
            Column::make('amount', 'Amount', 'money'),
            Column::make('status', 'Status', 'badge'),
            Column::make('received_at', 'Received', 'date'),
        ];
    }

    public function filters(): array
    {
        return ['status' => ['All statuses', self::STATUSES], 'type' => ['All types', self::TYPES]];
    }

    public function query(): Builder
    {
        return static::$model::query()->latest('claimed_at')->latest('id');
    }
}
