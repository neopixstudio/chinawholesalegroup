<?php

namespace App\Admin\Resources;

use App\Admin\Column;
use App\Admin\Field;
use App\Admin\Resource;
use App\Models\Affiliate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/** Affiliates sign up themselves; admins approve them, set custom rates and suspend them. */
class AffiliateResource extends Resource
{
    public static string $uri = 'affiliates';
    public static string $model = Affiliate::class;
    public static string $title = 'Affiliates';
    public static string $singular = 'Affiliate';
    public static string $subtitle = 'People who earn a commission on the orders they refer';
    public static array $search = ['name', 'email', 'code', 'phone'];
    public static bool $canCreate = false;
    // Deleting would take their commissions and payout records with it; suspend instead.
    public static bool $canDelete = false;

    public function fields(): array
    {
        return [
            Field::text('name', 'Name')->required(),
            Field::email('email', 'Email')->required(),
            Field::text('phone', 'Phone'),
            Field::select('status', 'Status', Affiliate::STATUSES)->required(),
            Field::number('commission_rate', 'Commission rate (%)')->rules(['nullable', 'numeric', 'min:0', 'max:100']),
            Field::url('website', 'Website'),
            Field::textarea('promo_method', 'How they promote'),
            Field::select('payout_method', 'Payout method', Options::paymentChannels()),
            Field::textarea('payout_details', 'Payout details'),
        ];
    }

    public function columns(): array
    {
        return [
            Column::make('name', 'Affiliate'),
            Column::make('email', 'Email'),
            Column::make('code', 'Code', 'code'),
            Column::make('status', 'Status', 'badge'),
            Column::make('commission_rate', 'Rate %'),
            Column::make('orders_count', 'Orders'),
            Column::make('created_at', 'Joined', 'date'),
        ];
    }

    public function filters(): array
    {
        return ['status' => ['All statuses', Affiliate::STATUSES]];
    }

    public function rules(?Model $model): array
    {
        return ['email' => ['required', 'email', 'max:255', Rule::unique('affiliates', 'email')->ignore($model?->getKey())]];
    }

    public function actions(): array
    {
        return [
            'approve' => ['Approve', 'Approve this affiliate? Their links start earning commission.'],
            'reject' => ['Reject', 'Reject this application? They can no longer sign in.'],
            'suspend' => ['Suspend', 'Suspend this affiliate? They are signed out and stop earning.'],
        ];
    }

    public function actionsFor(Model $model): array
    {
        return match ($model->status) {
            'pending' => ['approve', 'reject'],
            'approved' => ['suspend'],
            'rejected', 'suspended' => ['approve'],
            default => [],
        };
    }

    public function runAction(string $action, Model $model): string
    {
        $status = ['approve' => 'approved', 'reject' => 'rejected', 'suspend' => 'suspended'][$action];
        $model->update(['status' => $status] + ($status === 'approved' ? ['approved_at' => $model->approved_at ?? now()] : []));

        return "{$model->name} is now {$status}.";
    }

    public function query(): Builder
    {
        return parent::query()->withCount('orders');
    }
}
