<?php

namespace App\Http\Controllers\Admin;

use App\Admin\Resources\StockAdjustmentResource;
use App\Http\Controllers\Controller;
use App\Inventory\Costing;
use App\Inventory\Operations;
use App\Inventory\Stock;
use App\Inventory\StockItem;
use App\Inventory\StockLevel;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockAdjustment;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use App\Support\DocumentNumber;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class InventoryController extends Controller
{
    /** Stock across all warehouses, one row per product or variant. */
    public function index(Request $request)
    {
        $warehouses = Warehouse::where('is_active', true)->orderByDesc('is_default')->orderBy('name')->get(['id', 'name', 'code', 'is_default']);

        if (! $request->ajax() || $request->header('X-Inertia')) {
            return Inertia::render('admin/inventory/Index', [
                'warehouses' => $warehouses,
                'categories' => Category::orderBy('name')->get(['id', 'name']),
                'reasons' => StockAdjustmentResource::REASONS,
                'directions' => StockAdjustment::DIRECTIONS,
                'stockLevels' => StockLevel::FILTERS,
            ]);
        }

        $level = array_key_exists((string) $request->query('stock'), StockLevel::FILTERS) ? $request->query('stock') : null;
        $products = $this->products($request)
            ->when($level, fn ($q) => StockLevel::whereProduct($q, $level))
            ->when($request->boolean('no_cost'), fn ($q) => Costing::whereProductMissing($q))
            ->when($request->boolean('active'), fn ($q) => $q->where('is_active', true))
            ->paginate(20)->withQueryString();
        $stocks = $this->stockRows($products->getCollection());

        $products->setCollection($products->getCollection()->flatMap(fn ($product) => $this->rows($product, $stocks, $warehouses))
            // A product can match through one variant; leave its other variants out.
            ->when($level, fn ($rows) => $rows->where('status', $level)->values())
            ->when($request->boolean('no_cost'), fn ($rows) => $rows->where('cost', '<=', 0)->values()));

        return response()->json(['items' => $products]);
    }

    /** A stock adjustment from the overview: the same change for one item, or for each ticked item. */
    public function adjust(Request $request)
    {
        $request->mergeIfMissing(['items' => [$request->input('item')]]);
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*' => ['required', 'distinct', 'regex:/^\d+:\d+$/'],
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'quantity' => ['required', 'integer', 'not_in:0'],
            'reason' => ['required', 'in:' . implode(',', array_keys(StockAdjustmentResource::REASONS))],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $adjustment = StockAdjustment::create([
            'number' => DocumentNumber::next('ADJ', StockAdjustment::class),
            'warehouse_id' => $validated['warehouse_id'],
            'reason' => $validated['reason'],
            'date' => now()->toDateString(),
            'items' => array_map(fn ($item) => ['item' => $item, 'quantity' => (int) $validated['quantity']], array_values($validated['items'])),
            'notes' => $validated['notes'] ?? null,
        ]);

        try {
            Operations::applyAdjustment($adjustment);
        } catch (\Throwable $e) {
            $adjustment->delete();
            throw $e;
        }

        return response()->json(['message' => "Stock adjusted ({$adjustment->number})."]);
    }

    /** One warehouse's stock with its reorder levels and bin locations. */
    public function warehouse(Request $request)
    {
        $warehouses = Warehouse::orderByDesc('is_default')->orderBy('name')->get(['id', 'name', 'code', 'is_default', 'is_active']);
        $warehouse = $warehouses->firstWhere('id', (int) $request->warehouse) ?? $warehouses->firstWhere('is_default', true) ?? $warehouses->first();

        if (! $request->ajax() || $request->header('X-Inertia')) {
            return Inertia::render('admin/warehouses/Stock', [
                'warehouses' => $warehouses,
                'warehouseId' => $warehouse?->id,
                'categories' => Category::orderBy('name')->get(['id', 'name']),
            ]);
        }

        $products = $this->products($request)->paginate(25)->withQueryString();
        $stocks = $this->stockRows($products->getCollection(), $warehouse->id);

        $products->setCollection($products->getCollection()->flatMap(function ($product) use ($stocks, $warehouse) {
            return $this->items($product)->map(function ($item) use ($stocks, $warehouse) {
                $row = $stocks->get($warehouse->id . ':' . $item['key']);
                $quantity = (int) ($row->quantity ?? 0);
                $reorder = (int) ($row->reorder_level ?? 0);

                return $item + [
                    'quantity' => $quantity,
                    'reorder_level' => $reorder,
                    'bin_location' => $row->bin_location ?? null,
                    'value' => max($quantity, 0) * $item['cost'],
                    'status' => $quantity <= 0 ? 'out_of_stock' : ($reorder > 0 && $quantity <= $reorder ? 'reorder' : 'in_stock'),
                ];
            });
        }));

        return response()->json(['items' => $products]);
    }

    public function updateWarehouseStock(Request $request, Warehouse $warehouse)
    {
        $validated = $request->validate([
            'item' => ['required', 'regex:/^\d+:\d+$/'],
            'reorder_level' => ['required', 'integer', 'min:0'],
            'bin_location' => ['nullable', 'string', 'max:50'],
        ]);

        Stock::row($warehouse->id, StockItem::fromKey($validated['item']))
            ->update(['reorder_level' => $validated['reorder_level'], 'bin_location' => $validated['bin_location'] ?? null]);

        return response()->json(['message' => 'Saved.']);
    }

    /** Sets the reorder level or the bin of every ticked item in one warehouse. */
    public function bulkWarehouseStock(Request $request, Warehouse $warehouse)
    {
        $validated = $request->validate([
            'action' => ['required', 'in:reorder_level,bin_location'],
            'ids' => ['required', 'array', 'min:1', 'max:200'],
            'ids.*' => ['distinct', 'regex:/^\d+:\d+$/'],
            'value' => $request->input('action') === 'reorder_level' ? ['required', 'integer', 'min:0'] : ['nullable', 'string', 'max:50'],
        ]);

        DB::transaction(function () use ($validated, $warehouse) {
            foreach ($validated['ids'] as $key) {
                Stock::row($warehouse->id, StockItem::fromKey($key))->update([$validated['action'] => $validated['value'] ?? null]);
            }
        });
        $count = count($validated['ids']);

        return response()->json(['message' => $count.($count === 1 ? ' item' : ' items').' updated.', 'done' => $count, 'skipped' => 0]);
    }

    private function products(Request $request)
    {
        return Product::with(['variants:id,product_id,name,sku,cost_price,stock', 'category:id,name'])
            ->when($request->search, fn ($q, $search) => $q->where(fn ($q) => $q->where('title', 'like', "%{$search}%")
                ->orWhereHas('variants', fn ($q) => $q->where('sku', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%"))))
            ->when($request->category, fn ($q, $category) => $q->where('category_id', $category))
            ->orderBy('title');
    }

    /** Warehouse stock for the given products, keyed "warehouse:product:variant". */
    private function stockRows(Collection $products, ?int $warehouseId = null): Collection
    {
        return WarehouseStock::whereIn('product_id', $products->pluck('id'))
            ->when($warehouseId, fn ($q) => $q->where('warehouse_id', $warehouseId))
            ->get()
            ->keyBy(fn ($row) => "{$row->warehouse_id}:{$row->product_id}:" . ($row->product_variant_id ?? 0));
    }

    /** The stock items of one product: itself, or each of its variants. */
    private function items(Product $product): Collection
    {
        $base = ['product' => $product->title, 'slug' => $product->slug, 'category' => $product->category?->name];

        return $product->variants->isEmpty()
            ? collect([$base + ['key' => "{$product->id}:0", 'variant' => null, 'sku' => null, 'cost' => (float) $product->cost_price, 'stock' => (int) $product->stock]])
            : $product->variants->map(fn ($variant) => $base + [
                'key' => "{$product->id}:{$variant->id}", 'variant' => $variant->name, 'sku' => $variant->sku,
                'cost' => (float) ($variant->cost_price ?? $product->cost_price), 'stock' => (int) $variant->stock,
            ]);
    }

    private function rows(Product $product, Collection $stocks, Collection $warehouses): Collection
    {
        return $this->items($product)->map(function ($item) use ($stocks, $warehouses) {
            $byWarehouse = $warehouses->mapWithKeys(fn ($w) => [$w->id => (int) ($stocks->get("{$w->id}:{$item['key']}")->quantity ?? 0)]);
            $total = $byWarehouse->sum();

            return $item + [
                'warehouses' => $byWarehouse,
                'total' => $total,
                'value' => max($total, 0) * $item['cost'],
                'status' => StockLevel::of($item['stock']),
            ];
        });
    }
}
