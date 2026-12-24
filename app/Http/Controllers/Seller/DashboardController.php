<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Marketplace\Commissions;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $seller = Auth::guard('seller')->user();
        $balance = Commissions::sellerBalance($seller);
        $lines = OrderItem::where('seller_id', $seller->id);

        $daily = $seller->earnings()->where('status', '!=', 'cancelled')->where('created_at', '>=', now()->subDays(29)->startOfDay())
            ->get(['net', 'created_at'])
            ->groupBy(fn ($earning) => $earning->created_at->toDateString())
            ->map(fn ($day) => round($day->sum('net'), 2));

        return Inertia::render('seller/Dashboard', [
            'stats' => [
                'available' => $balance['available'],
                'upcoming' => $balance['upcoming'],
                'lifetime' => $balance['lifetime'],
                'open_lines' => (clone $lines)->where('fulfilment_status', '!=', 'dispatched')
                    ->whereHas('order', fn ($q) => $q->whereNotIn('status', Order::VOID))->count(),
                'live_products' => $seller->ownProducts()->where('is_active', true)->count(),
                'pending_products' => $seller->ownProducts()->where('review_status', 'pending')->count(),
                'rate' => $seller->rate(),
            ],
            'chart' => collect(range(29, 0))->map(function ($daysAgo) use ($daily) {
                $day = now()->subDays($daysAgo);

                return ['label' => $day->format('j M'), 'value' => (float) ($daily[$day->toDateString()] ?? 0)];
            })->values(),
            'recent' => (clone $lines)->with(['order:id,order_number,status,customer_name,city,created_at', 'product:id,title', 'product.images', 'earning'])
                ->latest('id')->limit(5)->get()->map(fn (OrderItem $item) => OrderController::present($item)),
        ]);
    }
}
