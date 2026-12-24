<?php

namespace App\Admin\Resources;

use App\Admin\Column;
use App\Admin\Field;
use App\Admin\Resource;
use App\Models\Seller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class StoreResource extends Resource
{
    public static string $uri = 'marketplace/stores';
    public static string $model = Seller::class;
    public static string $title = 'Stores';
    public static string $singular = 'Store';
    public static string $subtitle = 'Vendor storefronts. Create new stores from Marketplace → Vendors.';
    public static array $search = ['store_name', 'name', 'email'];
    public static bool $canCreate = false;
    public static bool $canDelete = false;

    public const STATUSES = ['published' => 'Published', 'blocked' => 'Blocked'];

    public function fields(): array
    {
        return [
            Field::text('store_name', 'Store name')->required(),
            Field::select('store_status', 'Status', self::STATUSES)->required(),
            Field::imageUrl('store_logo', 'Logo'),
            Field::textarea('description', 'Description'),
        ];
    }

    public function columns(): array
    {
        return [
            Column::make('store_logo', 'Logo', 'image'),
            Column::make('store_name', 'Store'),
            Column::make('name', 'Owner'),
            Column::make('email', 'Email'),
            Column::make('products_count', 'Products'),
            Column::make('verified', 'Verified', 'boolean')->value(fn ($seller) => $seller->verified_at !== null),
            Column::make('store_status', 'Status', 'badge'),
        ];
    }

    public function filters(): array
    {
        return ['store_status' => ['All statuses', self::STATUSES]];
    }

    public function actions(): array
    {
        return ['block' => ['Block', 'Block this store?'], 'publish' => ['Publish']];
    }

    public function actionsFor(Model $model): array
    {
        return [$model->store_status === 'blocked' ? 'publish' : 'block'];
    }

    public function runAction(string $action, Model $model): string
    {
        $model->update(['store_status' => $action === 'block' ? 'blocked' : 'published']);

        return "Store {$model->store_status}.";
    }

    public function query(): Builder
    {
        return parent::query()->withCount('products');
    }
}
