<?php

namespace App\Admin\Resources;

use App\Admin\Column;
use App\Admin\Field;
use App\Admin\Resource;
use App\Inventory\Operations;
use App\Models\PurchaseOrder;
use App\Support\Currencies;
use App\Support\DocumentNumber;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class PurchaseOrderResource extends Resource
{
    use ItemLines;

    public static string $uri = 'inventory/purchase-orders';
    public static string $model = PurchaseOrder::class;
    public static string $title = 'Purchase Orders';
    public static string $singular = 'Purchase order';
    public static string $subtitle = 'Stock bought from suppliers. Receiving an order adds the stock to its warehouse, updates average cost and records what you owe.';
    public static array $search = ['number', 'notes'];

    public const STATUSES = ['draft' => 'Draft', 'ordered' => 'Ordered', 'received' => 'Received', 'cancelled' => 'Cancelled'];

    public function fields(): array
    {
        return [
            Field::belongsTo('supplier_id', 'Supplier', Options::suppliers())->required(),
            Field::belongsTo('warehouse_id', 'Receive into', Options::warehouses())->required(),
            Field::select('currency', 'Currency', fn () => Currencies::options())->required()->default('CNY'),
            Field::number('exchange_rate', 'Exchange rate to BDT')->rules(['gt:0'])->help('Leave empty to use the latest rate'),
            Field::date('order_date', 'Order date')->required()->default(now()->toDateString()),
            Field::date('expected_date', 'Expected arrival'),
            Field::repeater('items', 'Items', [
                Field::belongsTo('item', 'Product', Options::stockItems())->required(),
                Field::number('quantity', 'Quantity')->required(),
                Field::money('unit_cost', 'Unit cost (order currency)')->required(),
            ]),
            Field::money('shipping_cost', 'Freight & other costs (order currency)')->default(0)->help('Spread over the items by value. Record customs duties as a Bill of Entry instead.'),
            Field::textarea('notes', 'Notes'),
        ];
    }

    public function rules(?Model $model): array
    {
        return self::itemRules(withCost: true) + ['expected_date' => ['nullable', 'date', 'after_or_equal:order_date']];
    }

    public function fill(Model $model, array $data, Request $request): void
    {
        $data['items'] = self::cleanLines($data['items'], ['item', 'quantity', 'unit_cost']);
        parent::fill($model, $data, $request);

        $model->subtotal = round(collect($model->items)->sum(fn ($line) => $line['quantity'] * $line['unit_cost']), 2);
        $model->shipping_cost = (float) ($model->shipping_cost ?? 0);
        $model->total = $model->subtotal + $model->shipping_cost;
        $model->exchange_rate = $model->currency === Currencies::base() ? 1 : ((float) ($data['exchange_rate'] ?? 0) ?: Currencies::rate($model->currency));
        $model->total_base = round($model->total * $model->exchange_rate, 2);
        $model->number ??= DocumentNumber::next('PO', PurchaseOrder::class);
        $model->status ??= 'draft';
    }

    public function editable(Model $model): bool
    {
        return in_array($model->status, ['draft', 'ordered']);
    }

    public function deletable(Model $model): bool
    {
        return in_array($model->status, ['draft', 'cancelled']) && ! $model->payments()->exists();
    }

    public function actions(): array
    {
        return [
            'order' => ['Mark ordered'],
            'receive' => ['Receive stock', 'Receive every item into the warehouse? Stock, average cost and supplier balance will be updated.'],
            'cancel' => ['Cancel', 'Cancel this purchase order?'],
        ];
    }

    public function actionsFor(Model $model): array
    {
        return match ($model->status) {
            'draft' => ['order', 'receive', 'cancel'],
            'ordered' => ['receive', 'cancel'],
            default => [],
        };
    }

    public function runAction(string $action, Model $model): string
    {
        match ($action) {
            'order' => $model->update(['status' => 'ordered']),
            'receive' => Operations::receivePurchase($model),
            'cancel' => $model->update(['status' => 'cancelled']),
        };

        return "{$model->number} " . ['order' => 'marked as ordered.', 'receive' => 'received into stock.', 'cancel' => 'cancelled.'][$action];
    }

    public function columns(): array
    {
        return [
            Column::make('number', 'PO', 'code'),
            Column::make('supplier.name', 'Supplier'),
            Column::make('warehouse.name', 'Warehouse'),
            Column::make('order_date', 'Ordered', 'date'),
            Column::make('items', 'Items', 'list')->value(fn ($order) => self::lineSummary($order->items)),
            Column::make('total', 'Total')->value(fn ($order) => $order->currency . ' ' . number_format((float) $order->total, 2)),
            Column::make('total_base', 'In BDT', 'money')->value(fn ($order) => round((float) $order->total * (float) $order->exchange_rate, 2)),
            Column::make('paid', 'Paid (BDT)', 'money')->value(fn ($order) => (float) $order->paid),
            Column::make('status', 'Status', 'badge'),
        ];
    }

    public function filters(): array
    {
        return ['status' => ['All statuses', self::STATUSES], 'supplier_id' => ['All suppliers', (Options::suppliers())()]];
    }

    public function query(): Builder
    {
        return parent::query()->with(['supplier:id,name', 'warehouse:id,name'])->withSum('payments as paid', 'amount');
    }
}
