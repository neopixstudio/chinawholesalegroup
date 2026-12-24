<?php

namespace App\Admin\Resources;

use App\Accounting\CompanyPostings;
use App\Admin\Column;
use App\Admin\Field;
use App\Admin\Resource;
use App\Models\Shareholder;
use App\Models\ShareTransaction;
use App\Support\Company;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ShareTransactionResource extends Resource
{
    public static string $uri = 'company/share-register';
    public static string $model = ShareTransaction::class;
    public static string $title = 'Share Register';
    public static string $singular = 'Share transaction';
    public static string $subtitle = 'Share issues, transfers between shareholders and buybacks. Issues and buybacks are posted to Share Capital and Share Premium.';
    public static array $search = ['reference', 'notes'];

    public const TYPES = ['issue' => 'Issue (allotment)', 'transfer' => 'Transfer to another shareholder', 'buyback' => 'Buyback'];

    public function fields(): array
    {
        $holders = fn () => Shareholder::orderBy('name')->pluck('name', 'id')->all();

        return [
            Field::select('type', 'Type', self::TYPES)->required()->default('issue'),
            Field::belongsTo('shareholder_id', 'Shareholder', $holders)->required()->help('For transfers, the shareholder giving up the shares'),
            Field::belongsTo('counterparty_id', 'Transferred to', $holders)->help('Transfers only'),
            Field::number('shares', 'Number of shares')->required()->rules(['integer', 'min:1']),
            Field::money('price_per_share', 'Price per share (৳)')->default(Company::faceValue())->help('Face value is ৳' . Company::faceValue() . '; anything above it is share premium'),
            Field::belongsTo('account_id', 'Money received into / paid from', Options::moneyAccounts())->help('Issues and buybacks'),
            Field::date('date', 'Date')->required()->default(now()->toDateString()),
            Field::text('reference', 'Reference')->help('e.g. board resolution or share certificate no.'),
            Field::textarea('notes', 'Notes'),
        ];
    }

    public function fill(Model $model, array $data, Request $request): void
    {
        parent::fill($model, $data, $request);

        if ($model->type === 'transfer') {
            if (! $model->counterparty_id || $model->counterparty_id == $model->shareholder_id) {
                throw ValidationException::withMessages(['counterparty_id' => 'Choose who receives the shares.']);
            }
            $model->account_id = null;
        } else {
            $model->counterparty_id = null;
            if (! $model->account_id) {
                throw ValidationException::withMessages(['account_id' => 'Choose the account the money moved through.']);
            }
        }

        if (in_array($model->type, ['transfer', 'buyback'])) {
            $holder = Shareholder::find($model->shareholder_id);
            $held = $holder->sharesHeld() + ($model->exists && $model->getOriginal('shareholder_id') == $model->shareholder_id ? (int) $model->getOriginal('shares') : 0);
            if ($model->shares > $held) {
                throw ValidationException::withMessages(['shares' => "{$holder->name} holds only {$held} shares."]);
            }
        }
    }

    public function afterSave(Model $model, array $data): void
    {
        CompanyPostings::shareTransaction($model->load('shareholder'));
    }

    public function columns(): array
    {
        return [
            Column::make('date', 'Date', 'date'),
            Column::make('type', 'Type', 'badge'),
            Column::make('shareholder.name', 'Shareholder'),
            Column::make('counterparty.name', 'To'),
            Column::make('shares', 'Shares', 'number'),
            Column::make('price_per_share', 'Price', 'money'),
            Column::make('value', 'Value', 'money')->value(fn ($tx) => round($tx->shares * (float) $tx->price_per_share, 2)),
            Column::make('reference', 'Reference'),
        ];
    }

    public function filters(): array
    {
        return ['type' => ['All types', self::TYPES]];
    }

    public function query(): Builder
    {
        return static::$model::query()->with(['shareholder:id,name', 'counterparty:id,name'])->latest('date')->latest('id');
    }
}
