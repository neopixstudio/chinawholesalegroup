<?php

namespace App\Reports\Types;

use App\Models\Category;
use App\Models\Product;
use App\Reports\ProductProfit;
use App\Reports\Report;
use App\Reports\ReportContext;

class ProductsReport extends Report
{
    public static string $slug = 'products';
    public static string $title = 'Product Performance';
    public static string $description = 'Units sold, revenue, cost and profit for each product, including products that did not sell. Net sales are revenue after discounts and included VAT; profit is net sales less cost. A dash means a cost price is missing.';

    public function filters(): array
    {
        return ['category' => ['All categories', Category::orderBy('name')->pluck('name', 'id')->all()]];
    }

    public function build(ReportContext $context): array
    {
        $sales = ProductProfit::sales($context);
        $totalRevenue = (float) $sales->sum('revenue');

        // Trashed products stay in the report for periods in which they sold.
        $rows = Product::withTrashed()->where(fn ($q) => $q->whereNull('deleted_at')->orWhereIn('id', $sales->keys()))
            ->with('category:id,name')->withSum('variants as variant_stock', 'stock')->withCount('variants')
            ->when($context->filter('category'), fn ($q, $v) => $q->where('category_id', $v))
            ->get(['id', 'title', 'category_id', 'base_price', 'stock', 'rating', 'is_active'])
            ->map(fn ($product) => [
                'product' => $product->title,
                'category' => $product->category?->name,
                'price' => (float) $product->base_price,
                ...$sales[$product->id] ?? ['units' => 0, 'orders' => 0, 'revenue' => 0.0, 'net' => 0.0, 'cost' => 0.0, 'profit' => 0.0, 'margin' => null],
                'share' => self::percent($sales[$product->id]['revenue'] ?? 0, $totalRevenue),
                'stock' => $product->variants_count ? (int) $product->variant_stock : (int) $product->stock,
                'rating' => (float) $product->rating,
            ])
            ->sortBy([['revenue', 'desc'], ['product', 'asc']])
            ->values();

        $sold = $rows->where('units', '>', 0);
        $total = ProductProfit::total($sold);

        return [
            'summary' => [
                self::tile('Revenue', (float) $rows->sum('revenue'), 'money'),
                self::tile('Profit', $total['profit'], 'money'),
                self::tile('Margin', $total['margin'], 'percent'),
                self::tile('Units sold', (int) $rows->sum('units')),
                self::tile('Products sold', $sold->count()),
                self::tile('Products not sold', $rows->count() - $sold->count()),
                // Their profit is unknown, so it is missing from the profit and margin above.
                ...($total['uncosted'] ? [self::tile('Sold without a cost price', $total['uncosted'])] : []),
            ],
            'chart' => [
                'title' => 'Top 10 products by revenue',
                'format' => 'money',
                'points' => $sold->take(10)->map(fn ($row) => [
                    'label' => str($row['product'])->limit(14)->toString(), 'value' => $row['revenue'], 'note' => $row['product'] . ' · ' . $row['units'] . ' sold',
                ])->values(),
            ],
            'tables' => [[
                'title' => 'Products',
                'columns' => [
                    self::column('product', 'Product'),
                    self::column('category', 'Category'),
                    self::column('price', 'Price', 'money'),
                    self::column('units', 'Units sold', 'number'),
                    self::column('orders', 'Orders', 'number'),
                    self::column('revenue', 'Revenue', 'money'),
                    self::column('net', 'Net sales', 'money'),
                    self::column('cost', 'Cost', 'money'),
                    self::column('profit', 'Profit', 'money'),
                    self::column('margin', 'Margin', 'percent'),
                    self::column('share', 'Share of revenue', 'percent'),
                    self::column('stock', 'In stock', 'number'),
                    self::column('rating', 'Rating', 'number'),
                ],
                'rows' => $rows,
            ]],
        ];
    }
}
