<?php

namespace App\Admin\Resources;

use App\Admin\Column;
use App\Admin\Resource;
use App\Inventory\Stock;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Builder;

class StockMovementResource extends Resource
{
    public static string $uri = 'inventory/movements';
    public static string $model = StockMovement::class;
    public static string $title = 'Stock Movements';
    public static string $singular = 'Movement';
    public static string $subtitle = 'Every change to stock, in every warehouse: purchases, sales, cancellations, adjustments and transfers.';
    public static array $search = ['note'];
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
            Column::make('created_at', 'Date', 'datetime'),
            Column::make('item', 'Product')->value(fn ($movement) => ($movement->product?->title ?? 'Deleted product') . ($movement->variant ? ' — ' . $movement->variant->name : '')),
            Column::make('warehouse.name', 'Warehouse'),
            Column::make('type', 'Type', 'badge')->value(fn ($movement) => strtolower(Stock::TYPES[$movement->type] ?? $movement->type)),
            Column::make('quantity', 'Change')->value(fn ($movement) => $movement->quantity > 0 ? "+{$movement->quantity}" : (string) $movement->quantity),
            Column::make('balance_after', 'Balance'),
            Column::make('unit_cost', 'Unit cost', 'money'),
            Column::make('note', 'Reference'),
        ];
    }

    public function filters(): array
    {
        return ['warehouse_id' => ['All warehouses', (Options::warehouses())()], 'type' => ['All types', Stock::TYPES]];
    }

    public function query(): Builder
    {
        return parent::query()->with(['product:id,title', 'variant:id,name', 'warehouse:id,name']);
    }
}
