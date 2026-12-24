<?php

namespace App\Reports\Types;

use App\Models\Order;
use App\Models\Category;
use App\Models\OrderItem;
use App\Reports\ProductProfit;
use App\Reports\Report;
use App\Reports\ReportContext;

class CategoriesReport extends Report
{
    public static string $slug = 'categories';
    public static string $title = 'Category Sales';
    public static string $description = 'Which categories sell and earn the most. Profit is sales after discounts and included VAT, less cost. Products sold without a cost price are counted separately and left out of profit and margin.';

    public function build(ReportContext $context): array
    {
        $products = ProductProfit::sales($context)->groupBy('category_id');

        // Orders are counted here, as one order can hold several products of a category.
        $sales = OrderItem::query()
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->whereHas('order', fn ($q) => $q->whereBetween('created_at', $context->range())->whereNotIn('status', Order::VOID))
            ->selectRaw('products.category_id, SUM(order_items.quantity) as units, SUM(order_items.subtotal) as revenue, COUNT(DISTINCT order_items.order_id) as orders')
            ->groupBy('products.category_id')
            ->get()
            ->keyBy('category_id');

        $total = (float) $sales->sum('revenue');

        $rows = Category::withCount('products')->orderBy('name')->get()->map(fn ($category) => [
            'category' => $category->name,
            'products' => $category->products_count,
            'orders' => (int) ($sales[$category->id]->orders ?? 0),
            'units' => (int) ($sales[$category->id]->units ?? 0),
            'revenue' => (float) ($sales[$category->id]->revenue ?? 0),
            ...ProductProfit::total($products->get($category->id, collect())),
            'share' => self::percent((float) ($sales[$category->id]->revenue ?? 0), $total),
        ])->sortByDesc('revenue')->values();

        $profit = ProductProfit::total($products->flatten(1));

        return [
            'summary' => [
                self::tile('Revenue', $total, 'money'),
                self::tile('Profit', $profit['profit'], 'money'),
                self::tile('Margin', $profit['margin'], 'percent'),
                self::tile('Units sold', (int) $rows->sum('units')),
                self::tile('Categories with sales', $rows->where('units', '>', 0)->count()),
                self::tile('Top category', $rows->firstWhere('units', '>', 0)['category'] ?? '—', 'text'),
                ...($profit['uncosted'] ? [self::tile('Products without a cost price', $profit['uncosted'])] : []),
            ],
            'chart' => [
                'title' => 'Revenue by category',
                'format' => 'money',
                'points' => $rows->where('revenue', '>', 0)->take(12)->map(fn ($row) => [
                    'label' => str($row['category'])->limit(14)->toString(), 'value' => $row['revenue'], 'note' => $row['category'] . ' · ' . $row['units'] . ' sold',
                ])->values(),
            ],
            'tables' => [[
                'title' => 'Categories',
                'columns' => [
                    self::column('category', 'Category'),
                    self::column('products', 'Products', 'number'),
                    self::column('orders', 'Orders', 'number'),
                    self::column('units', 'Units sold', 'number'),
                    self::column('revenue', 'Revenue', 'money'),
                    self::column('profit', 'Profit', 'money'),
                    self::column('margin', 'Margin', 'percent'),
                    self::column('uncosted', 'Products without cost', 'number'),
                    self::column('share', 'Share', 'percent'),
                ],
                'rows' => $rows,
            ]],
        ];
    }
}
