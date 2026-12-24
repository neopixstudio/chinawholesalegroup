<?php

namespace App\Admin\Resources;

use App\Admin\Column;
use App\Admin\Field;
use App\Admin\Resource;
use App\Models\StockMovement;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class WarehouseResource extends Resource
{
    public static string $uri = 'warehouses';
    public static string $model = Warehouse::class;
    public static string $title = 'Warehouses';
    public static string $singular = 'Warehouse';
    public static string $subtitle = 'Places stock is kept. Orders ship from the default warehouse.';
    public static array $search = ['name', 'code'];

    public function fields(): array
    {
        return [
            Field::text('name', 'Name')->required(),
            Field::text('code', 'Code')->required()->rules(['alpha_dash', 'max:20'])->help('Short code, e.g. DHK or GZ'),
            Field::belongsTo('country_id', 'Country', Options::countries())
                ->help('A warehouse in your company country delivers locally, so customers are not asked to choose air or sea. Leave empty for an overseas warehouse.'),
            Field::text('manager', 'Manager'),
            Field::text('phone', 'Phone'),
            Field::boolean('is_default', 'Default warehouse')->help('Ships orders and receives stock edited on the product form'),
            Field::boolean('is_active', 'Active')->default(true),
            Field::textarea('address', 'Address'),
        ];
    }

    public function rules(?Model $model): array
    {
        return ['code' => ['required', 'alpha_dash', 'max:20', 'unique:warehouses,code,' . $model?->id]];
    }

    public function deletable(Model $model): bool
    {
        return ! $model->is_default && StockMovement::where('warehouse_id', $model->id)->doesntExist();
    }

    public function columns(): array
    {
        return [
            Column::make('name', 'Warehouse'),
            Column::make('code', 'Code', 'code'),
            Column::make('country.name', 'Country'),
            Column::make('manager', 'Manager'),
            Column::make('items', 'Items in stock', 'number')->value(fn ($warehouse) => (int) $warehouse->items_in_stock),
            Column::make('units', 'Units', 'number')->value(fn ($warehouse) => (int) $warehouse->units),
            Column::make('is_default', 'Default', 'boolean'),
            Column::make('is_active', 'Active', 'boolean'),
        ];
    }

    public function query(): Builder
    {
        return static::$model::query()
            ->with('country')
            ->withCount(['stocks as items_in_stock' => fn ($q) => $q->where('quantity', '>', 0)])
            ->withSum('stocks as units', 'quantity')
            ->orderByDesc('is_default')->orderBy('name');
    }
}
