<?php

namespace App\Admin\Resources;

use App\Admin\Column;
use App\Admin\Resource;
use App\Models\Seller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class UnverifiedVendorResource extends Resource
{
    public static string $uri = 'marketplace/unverified-vendors';
    public static string $model = Seller::class;
    public static string $title = 'Unverified Vendors';
    public static string $singular = 'Vendor';
    public static string $subtitle = 'New vendor accounts waiting for approval';
    public static array $search = ['name', 'email', 'store_name'];
    public static bool $canCreate = false;
    public static bool $canEdit = false;

    public function fields(): array
    {
        return [];
    }

    public function columns(): array
    {
        return [
            Column::make('name', 'Vendor'),
            Column::make('email', 'Email'),
            Column::make('store_name', 'Store'),
            Column::make('created_at', 'Registered', 'datetime'),
        ];
    }

    public function actions(): array
    {
        return ['approve' => ['Approve', 'Approve this vendor?']];
    }

    public function runAction(string $action, Model $model): string
    {
        $model->update(['verified_at' => now()]);

        return "{$model->name} has been verified.";
    }

    public function query(): Builder
    {
        return parent::query()->whereNull('verified_at');
    }
}
