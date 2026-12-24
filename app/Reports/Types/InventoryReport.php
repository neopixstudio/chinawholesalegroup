<?php

namespace App\Reports\Types;

use App\Http\Controllers\Admin\DashboardController;
use App\Models\Category;
use App\Models\Product;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use App\Reports\Report;
use App\Reports\ReportContext;

class InventoryReport extends Report
{
    public static string $slug = 'inventory';
    public static string $title = 'Inventory Report';
    public static string $description = 'Current stock for every product and variant, valued at cost and at selling price.';
    public static bool $dateRange = false;

    public const STATUSES = ['in_stock' => 'In stock', 'low_stock' => 'Low stock', 'out_of_stock' => 'Out of stock'];

    public function filters(): array
    {
        return [
            'stock_status' => ['All stock levels', self::STATUSES],
            'warehouse' => ['All warehouses', Warehouse::orderBy('name')->pluck('name', 'id')->all()],
            'category' => ['All categories', Category::orderBy('name')->pluck('name', 'id')->all()],
        ];
    }

    public function build(ReportContext $context): array
    {
        // With a warehouse chosen, quantities are that warehouse's; otherwise the total.
        $warehouseStock = $context->filter('warehouse')
            ? WarehouseStock::where('warehouse_id', $context->filter('warehouse'))->get()
                ->mapWithKeys(fn ($row) => [$row->product_id . ':' . ($row->product_variant_id ?? 0) => $row->quantity])
            : null;
        $stock = fn ($key, $total) => $warehouseStock ? (int) ($warehouseStock[$key] ?? 0) : (int) $total;

        $products = Product::with(['category:id,name', 'variants:id,product_id,name,sku,price,cost_price,stock'])
            ->when($context->filter('category'), fn ($q, $v) => $q->where('category_id', $v))
            ->orderBy('title')
            ->get(['id', 'title', 'category_id', 'base_price', 'cost_price', 'stock', 'is_active']);

        // Products with variants are stocked per variant; others hold their own stock.
        $rows = $products->flatMap(fn ($product) => $product->variants->isEmpty()
            ? [$this->row($product->title, null, null, $product->category?->name, (float) $product->cost_price, (float) $product->base_price, $stock("{$product->id}:0", $product->stock), $product->is_active)]
            : $product->variants->map(fn ($variant) => $this->row(
                $product->title, $variant->name, $variant->sku, $product->category?->name, (float) ($variant->cost_price ?? $product->cost_price),
                (float) $variant->price, $stock("{$product->id}:{$variant->id}", $variant->stock), $product->is_active,
            )))
            ->when($context->filter('stock_status'), fn ($rows, $status) => $rows->where('status', $status))
            ->sortBy([['stock', 'asc'], ['product', 'asc']])
            ->values();

        return [
            'summary' => [
                self::tile('Stock items', $rows->count()),
                self::tile('Units in stock', (int) $rows->sum('stock')),
                self::tile('Value at cost', (float) $rows->sum('value'), 'money'),
                self::tile('Value at retail', (float) $rows->sum('retail_value'), 'money'),
                self::tile('Low stock', $rows->where('status', 'low_stock')->count()),
                self::tile('Out of stock', $rows->where('status', 'out_of_stock')->count()),
            ],
            'chart' => null,
            'tables' => [[
                'title' => 'Stock levels',
                'columns' => [
                    self::column('product', 'Product'),
                    self::column('variant', 'Variant'),
                    self::column('sku', 'SKU'),
                    self::column('category', 'Category'),
                    self::column('cost', 'Unit cost', 'money'),
                    self::column('price', 'Price', 'money'),
                    self::column('stock', 'Stock', 'number'),
                    self::column('value', 'Value at cost', 'money'),
                    self::column('retail_value', 'Value at retail', 'money'),
                    self::column('status', 'Status', 'badge'),
                    self::column('listed', 'Listed'),
                ],
                'rows' => $rows,
            ]],
        ];
    }

    private function row(string $product, ?string $variant, ?string $sku, ?string $category, float $cost, float $price, int $stock, bool $active): array
    {
        return [
            'product' => $product,
            'variant' => $variant,
            'sku' => $sku,
            'category' => $category,
            'cost' => $cost,
            'price' => $price,
            'stock' => $stock,
            'value' => max($stock, 0) * $cost,
            'retail_value' => max($stock, 0) * $price,
            'status' => $stock <= 0 ? 'out_of_stock' : ($stock <= DashboardController::LOW_STOCK ? 'low_stock' : 'in_stock'),
            'listed' => $active ? 'Yes' : 'No',
        ];
    }
}
