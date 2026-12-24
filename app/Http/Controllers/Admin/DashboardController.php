<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Inventory\Costing;
use App\Inventory\StockLevel;
use App\Models\ContactMessage;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\Seller;
use App\Models\SellerWithdrawal;
use App\Models\StoreMessage;
use App\Models\Tax;
use App\Models\WholesaleApplication;
use App\Support\SalesPeriod;
use Inertia\Inertia;

class DashboardController extends Controller
{
    /** Stock at or below this level is flagged as low. */
    public const LOW_STOCK = 5;

    public function index()
    {
        $current = SalesPeriod::lastDays(30);
        $today = SalesPeriod::lastDays(1)->summary();

        return Inertia::render('admin/Dashboard', [
            'adminName' => auth('admin')->user()->name,
            'today' => ['revenue' => $today['revenue'], 'orders' => $today['orders']],
            'stats' => $current->summary(),
            'previous' => $current->previous()->summary(),
            'series' => $current->series(),
            'topProducts' => $current->topProducts(5),
            'recentOrders' => Order::latest()->limit(6)
                ->get(['id', 'order_number', 'customer_name', 'total_price', 'status', 'payment_status', 'created_at']),
            'lowStock' => $this->lowStock(),
            'attention' => $this->attention(),
        ]);
    }

    /** Queues that are waiting on an admin, with where to handle them. */
    private function attention(): array
    {
        return [
            ['label' => 'Pending orders', 'count' => Order::where('status', 'pending')->count(), 'href' => '/admin/orders?status=pending', 'icon' => 'ClipboardList'],
            ['label' => 'Return requests', 'count' => Order::where('return_status', 'requested')->count(), 'href' => '/admin/orders/returns', 'icon' => 'RotateCcw'],
            ['label' => 'Unpaid orders', 'count' => Order::whereNotIn('status', Order::VOID)->where('payment_status', 'unpaid')->count(), 'href' => '/admin/orders/incomplete', 'icon' => 'Wallet'],
            ['label' => 'Low stock items', 'count' => StockLevel::count(StockLevel::LOW), 'href' => '/admin/inventory?stock=low_stock&active=1', 'icon' => 'PackageMinus'],
            ['label' => 'Out of stock items', 'count' => StockLevel::count(StockLevel::OUT), 'href' => '/admin/inventory?stock=out_of_stock&active=1', 'icon' => 'PackageX'],
            ['label' => 'Items without a cost price', 'count' => Costing::missingCount(), 'href' => '/admin/inventory?no_cost=1&active=1', 'icon' => 'BadgeDollarSign'],
            // A 0% default rate says "no VAT" on purpose, and clears this.
            ['label' => 'VAT rate not set up', 'count' => Tax::current() ? 0 : 1, 'href' => '/admin/taxes', 'icon' => 'Receipt'],
            ['label' => 'Reviews to moderate', 'count' => Review::where('status', 'pending')->count(), 'href' => '/admin/reviews?status=pending', 'icon' => 'Star'],
            ['label' => 'Unread support tickets', 'count' => ContactMessage::where('is_read', false)->count(), 'href' => '/admin/contacts', 'icon' => 'Headset'],
            ['label' => 'Vendors awaiting approval', 'count' => Seller::whereNull('verified_at')->count(), 'href' => '/admin/marketplace/unverified-vendors', 'icon' => 'UserRoundSearch'],
            ['label' => 'Withdrawal requests', 'count' => SellerWithdrawal::whereIn('status', ['pending', 'processing'])->count(), 'href' => '/admin/marketplace/withdrawals', 'icon' => 'Banknote'],
            ['label' => 'Wholesale applications', 'count' => WholesaleApplication::where('status', 'pending')->count(), 'href' => '/admin/wholesale/applications', 'icon' => 'Building2'],
            ['label' => 'Unread vendor messages', 'count' => StoreMessage::where('is_read', false)->count(), 'href' => '/admin/marketplace/messages', 'icon' => 'MessagesSquare'],
        ];
    }

    /** Products without variants, whose own stock is what customers buy from. */
    private function lowStockQuery()
    {
        return Product::where('is_active', true)->whereDoesntHave('variants')->where('stock', '<=', self::LOW_STOCK);
    }

    private function lowStock(): array
    {
        $products = $this->lowStockQuery()->orderBy('stock')->limit(6)->get(['id', 'title', 'stock'])
            ->map(fn ($product) => ['title' => $product->title, 'variant' => null, 'stock' => $product->stock]);

        $variants = ProductVariant::with('product:id,title')->whereHas('product', fn ($q) => $q->where('is_active', true))->where('stock', '<=', self::LOW_STOCK)->orderBy('stock')->limit(6)->get()
            ->map(fn ($variant) => ['title' => $variant->product?->title, 'variant' => $variant->name, 'stock' => $variant->stock]);

        return $products->concat($variants)->sortBy('stock')->take(6)->values()->all();
    }
}
