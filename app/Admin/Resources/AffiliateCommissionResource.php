<?php

namespace App\Admin\Resources;

use App\Admin\Column;
use App\Admin\Resource;
use App\Models\AffiliateCommission;
use Illuminate\Database\Eloquent\Builder;

class AffiliateCommissionResource extends Resource
{
    public static string $uri = 'affiliates/commissions';
    public static string $model = AffiliateCommission::class;
    public static string $title = 'Affiliate Commissions';
    public static string $singular = 'Commission';
    public static string $subtitle = 'Earned on referred orders; available after delivery and the hold period';
    public static array $search = [];
    public static bool $canCreate = false;
    public static bool $canEdit = false;
    public static bool $canDelete = false;

    public function fields(): array
    {
        return [];
    }

    public function columns(): array
    {
        return [
            Column::make('affiliate.name', 'Affiliate'),
            Column::make('order.order_number', 'Order', 'code'),
            Column::make('base', 'Order value', 'money'),
            Column::make('rate', 'Rate %'),
            Column::make('amount', 'Commission', 'money'),
            Column::make('status', 'Status', 'badge'),
            Column::make('available_at', 'Available from', 'date'),
        ];
    }

    public function filters(): array
    {
        return ['status' => ['All statuses', AffiliateCommission::STATUSES]];
    }

    public function query(): Builder
    {
        return parent::query()->with(['affiliate:id,name', 'order:id,order_number']);
    }
}
