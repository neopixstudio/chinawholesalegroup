<?php

namespace App\Admin\Resources;

use App\Admin\Column;
use App\Admin\Field;
use App\Admin\Resource;
use App\Inventory\Operations;
use App\Models\StockAdjustment;
use App\Support\DocumentNumber;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class StockAdjustmentResource extends Resource
{
    use ItemLines;

    public static string $uri = 'inventory/adjustments';
    public static string $model = StockAdjustment::class;
    public static string $title = 'Stock Adjustments';
    public static string $singular = 'Stock adjustment';
    public static string $subtitle = 'Corrections for damaged, lost or found stock and stock counts. Damaged, lost and expired stock is posted to the books as a write-off, at cost. Adjustments are final; record a new one to undo.';
    public static array $search = ['number', 'notes'];
    public static bool $canEdit = false;
    public static bool $canDelete = false;

    public const REASONS = [
        'count_correction' => 'Stock count correction', 'damaged' => 'Damaged', 'lost' => 'Lost or stolen',
        'expired' => 'Expired', 'found' => 'Found', 'other' => 'Other',
    ];

    public function fields(): array
    {
        return [
            Field::belongsTo('warehouse_id', 'Warehouse', Options::warehouses())->required(),
            Field::select('reason', 'Reason', self::REASONS)->required()->default('count_correction')
                ->help('Damaged, lost and expired only remove stock; found only adds it'),
            Field::date('date', 'Date')->required()->default(now()->toDateString()),
            Field::repeater('items', 'Items', [
                Field::belongsTo('item', 'Product', Options::stockItems())->required(),
                Field::number('quantity', 'Change (+ add / − remove)')->required(),
            ]),
            Field::textarea('notes', 'Notes'),
        ];
    }

    public function rules(?Model $model): array
    {
        return self::itemRules(signed: true);
    }

    public function fill(Model $model, array $data, Request $request): void
    {
        $data['items'] = self::cleanLines($data['items'], ['item', 'quantity']);
        parent::fill($model, $data, $request);
        $model->number = DocumentNumber::next('ADJ', StockAdjustment::class);
    }

    public function afterSave(Model $model, array $data): void
    {
        Operations::applyAdjustment($model);
    }

    public function columns(): array
    {
        return [
            Column::make('number', 'Adjustment', 'code'),
            Column::make('date', 'Date', 'date'),
            Column::make('warehouse.name', 'Warehouse'),
            Column::make('reason', 'Reason')->value(fn ($adjustment) => self::REASONS[$adjustment->reason] ?? $adjustment->reason),
            Column::make('items', 'Items', 'list')->value(fn ($adjustment) => self::lineSummary($adjustment->items, signed: true)),
            Column::make('value', 'Value at cost', 'money'),
            // Without a cost price the loss has no value yet; Costing posts it once the cost is entered.
            Column::make('entries', 'Journal entry')->value(fn ($adjustment) => $adjustment->entries->pluck('number')
                ->when($adjustment->uncosted_count > 0, fn ($numbers) => $numbers->push('Needs a cost price'))->implode(', ')),
        ];
    }

    public function filters(): array
    {
        return ['warehouse_id' => ['All warehouses', (Options::warehouses())()], 'reason' => ['All reasons', self::REASONS]];
    }

    public function query(): Builder
    {
        return parent::query()->with(['warehouse:id,name', 'entries:id,number,reference_type,reference_id'])
            ->withCount(['movements as uncosted_count' => fn ($q) => $q->where(fn ($q) => $q->whereNull('unit_cost')->orWhere('unit_cost', '<=', 0))]);
    }
}
