<?php

namespace App\Admin\Resources;

use App\Admin\Column;
use App\Admin\Field;
use App\Admin\Resource;
use App\Inventory\Operations;
use App\Models\StockTransfer;
use App\Support\DocumentNumber;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class StockTransferResource extends Resource
{
    use ItemLines;

    public static string $uri = 'warehouses/transfers';
    public static string $model = StockTransfer::class;
    public static string $title = 'Stock Transfers';
    public static string $singular = 'Stock transfer';
    public static string $subtitle = 'Moves stock between warehouses: dispatch takes it out of the source, receive puts it into the destination.';
    public static array $search = ['number', 'notes'];

    public const STATUSES = ['draft' => 'Draft', 'in_transit' => 'In transit', 'received' => 'Received', 'cancelled' => 'Cancelled'];

    public function fields(): array
    {
        return [
            Field::belongsTo('from_warehouse_id', 'From', Options::warehouses())->required(),
            Field::belongsTo('to_warehouse_id', 'To', Options::warehouses())->required()->rules(['different:from_warehouse_id']),
            Field::repeater('items', 'Items', [
                Field::belongsTo('item', 'Product', Options::stockItems())->required(),
                Field::number('quantity', 'Quantity')->required(),
            ]),
            Field::textarea('notes', 'Notes'),
        ];
    }

    public function rules(?Model $model): array
    {
        return self::itemRules();
    }

    public function fill(Model $model, array $data, Request $request): void
    {
        $data['items'] = self::cleanLines($data['items'], ['item', 'quantity']);
        parent::fill($model, $data, $request);
        $model->number ??= DocumentNumber::next('TR', StockTransfer::class);
        $model->status ??= 'draft';
    }

    public function editable(Model $model): bool
    {
        return $model->status === 'draft';
    }

    public function deletable(Model $model): bool
    {
        return in_array($model->status, ['draft', 'cancelled']);
    }

    public function actions(): array
    {
        return [
            'dispatch' => ['Dispatch', 'Take these items out of the source warehouse now?'],
            'receive' => ['Receive', 'Confirm the items arrived at the destination warehouse?'],
            'cancel' => ['Cancel', 'Cancel this transfer? Items in transit return to the source warehouse.'],
        ];
    }

    public function actionsFor(Model $model): array
    {
        return match ($model->status) {
            'draft' => ['dispatch', 'cancel'],
            'in_transit' => ['receive', 'cancel'],
            default => [],
        };
    }

    public function runAction(string $action, Model $model): string
    {
        match ($action) {
            'dispatch' => Operations::dispatchTransfer($model),
            'receive' => Operations::receiveTransfer($model),
            'cancel' => Operations::cancelTransfer($model),
        };

        return "{$model->number} " . ['dispatch' => 'dispatched.', 'receive' => 'received.', 'cancel' => 'cancelled.'][$action];
    }

    public function columns(): array
    {
        return [
            Column::make('number', 'Transfer', 'code'),
            Column::make('fromWarehouse.name', 'From'),
            Column::make('toWarehouse.name', 'To'),
            Column::make('items', 'Items', 'list')->value(fn ($transfer) => self::lineSummary($transfer->items)),
            Column::make('dispatched_at', 'Dispatched', 'datetime'),
            Column::make('received_at', 'Received', 'datetime'),
            Column::make('status', 'Status', 'badge'),
        ];
    }

    public function filters(): array
    {
        return ['status' => ['All statuses', self::STATUSES]];
    }

    public function query(): Builder
    {
        return parent::query()->with(['fromWarehouse:id,name', 'toWarehouse:id,name']);
    }
}
