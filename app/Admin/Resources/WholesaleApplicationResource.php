<?php

namespace App\Admin\Resources;

use App\Admin\Column;
use App\Admin\Field;
use App\Admin\Resource;
use App\Models\Setting;
use App\Models\User;
use App\Models\WholesaleApplication;
use Illuminate\Database\Eloquent\Model;

class WholesaleApplicationResource extends Resource
{
    public static string $uri = 'wholesale/applications';
    public static string $model = WholesaleApplication::class;
    public static string $title = 'Wholesale Applications';
    public static string $singular = 'Application';
    public static string $subtitle = 'Requests from businesses to buy at wholesale prices';
    public static array $search = ['business_name', 'contact_name', 'email'];

    public const STATUSES = ['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'];

    public function fields(): array
    {
        return [
            Field::text('business_name', 'Business name')->required(),
            Field::text('business_type', 'Business type'),
            Field::text('contact_name', 'Contact name')->required(),
            Field::email('email', 'Email')->required(),
            Field::text('phone', 'Phone'),
            Field::text('tax_id', 'Trade licence / Tax ID'),
            Field::belongsTo('customer_group_id', 'Customer group', Options::customerGroups())
                ->help('Group assigned on approval. Defaults to the one in Wholesale Settings.'),
            Field::select('status', 'Status', self::STATUSES)->required()->default('pending'),
            Field::textarea('address', 'Address'),
            Field::textarea('message', 'Message'),
        ];
    }

    public function columns(): array
    {
        return [
            Column::make('business_name', 'Business'),
            Column::make('contact_name', 'Contact'),
            Column::make('email', 'Email'),
            Column::make('phone', 'Phone'),
            Column::make('customerGroup.name', 'Group'),
            Column::make('status', 'Status', 'badge'),
            Column::make('created_at', 'Applied', 'date'),
        ];
    }

    public function filters(): array
    {
        return ['status' => ['All statuses', self::STATUSES]];
    }

    public function actions(): array
    {
        return ['approve' => ['Approve', 'Approve this application and move the customer into the wholesale group?'], 'reject' => ['Reject', 'Reject this application?']];
    }

    public function actionsFor(Model $model): array
    {
        return $model->status === 'pending' ? ['approve', 'reject'] : [];
    }

    public function runAction(string $action, Model $model): string
    {
        if ($action === 'reject') {
            $model->update(['status' => 'rejected']);

            return 'Application rejected.';
        }

        $groupId = $model->customer_group_id ?: Setting::get('wholesale_default_group_id') ?: null;
        $user = $model->user ?? User::where('email', $model->email)->first();

        $model->update(['status' => 'approved', 'customer_group_id' => $groupId, 'user_id' => $user?->id]);

        if ($user && $groupId) {
            $user->update(['customer_group_id' => $groupId]);

            return "Application approved. {$user->name} is now in the wholesale group.";
        }

        return $user
            ? 'Application approved. Choose a customer group to give this customer wholesale pricing.'
            : 'Application approved. No customer account uses this email yet, so no group was assigned.';
    }

    public function query(): \Illuminate\Database\Eloquent\Builder
    {
        return parent::query()->with('customerGroup:id,name');
    }
}
