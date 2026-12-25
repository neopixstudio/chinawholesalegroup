<?php

namespace App\Mcp\Tools;

use App\Inventory\StockLevel;
use App\Mcp\ModelRegistry;
use App\Models\ContactMessage;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Carbon\CarbonInterface;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('site_stats')]
#[Description('Quick overview of the shop: orders and sales (BDT, without cancelled and returned orders) today, in the last 7 days and this month, orders by status, products, stock warnings, customers, and what is waiting for an answer.')]
#[IsReadOnly]
class SiteStats extends ShopTool
{
    protected function run(Request $request, ModelRegistry $registry): array
    {
        $today = now(config('app.shop_timezone'))->startOfDay();

        return [
            'today' => $this->sales($today),
            'last_7_days' => $this->sales($today->subDays(6)),
            'this_month' => $this->sales($today->startOfMonth()),
            'orders_by_status' => Order::query()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status')->all(),
            'products' => [
                'active' => Product::whereStatus('active')->count(),
                'inactive' => Product::whereStatus('inactive')->count(),
                'draft' => Product::whereStatus('draft')->count(),
                'low_stock' => StockLevel::whereProductTotal(Product::query(), StockLevel::LOW)->count(),
                'out_of_stock' => StockLevel::whereProductTotal(Product::query(), StockLevel::OUT)->count(),
            ],
            'customers' => User::count(),
            'unread_messages' => ContactMessage::where('is_read', false)->count(),
            'reviews_to_approve' => Review::where('status', 'pending')->count(),
        ];
    }

    /** @return array{orders: int, sales: float} */
    private function sales(CarbonInterface $since): array
    {
        $orders = Order::query()->where('created_at', '>=', $since->utc())->whereNotIn('status', Order::VOID);

        return ['orders' => $orders->count(), 'sales' => round((float) $orders->sum('total_price'), 2)];
    }
}
