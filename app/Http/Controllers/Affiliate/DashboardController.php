<?php

namespace App\Http\Controllers\Affiliate;

use App\Http\Controllers\Controller;
use App\Marketplace\Commissions;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $affiliate = Auth::guard('affiliate')->user();
        $since = now()->subDays(29)->startOfDay();
        $balance = Commissions::affiliateBalance($affiliate);

        $clicks = $affiliate->clicks()->where('created_at', '>=', $since)->get(['created_at'])->countBy(fn ($c) => $c->created_at->toDateString());
        $orders = $affiliate->orders()->where('created_at', '>=', $since)->get(['created_at'])->countBy(fn ($o) => $o->created_at->toDateString());
        $clickCount = $clicks->sum();
        $orderCount = $orders->sum();

        return Inertia::render('affiliate/Dashboard', [
            'stats' => [
                'clicks' => $clickCount,
                'orders' => $orderCount,
                'conversion' => $clickCount ? round($orderCount / $clickCount * 100, 1) : 0,
                'available' => $balance['available'],
                'upcoming' => $balance['upcoming'],
                'lifetime' => $balance['lifetime'],
                'rate' => $affiliate->rate(),
            ],
            'chart' => collect(range(29, 0))->map(function ($daysAgo) use ($clicks, $orders) {
                $day = now()->subDays($daysAgo);

                return [
                    'label' => $day->format('j M'),
                    'value' => (int) ($clicks[$day->toDateString()] ?? 0),
                    'note' => ($clicks[$day->toDateString()] ?? 0) . ' clicks · ' . ($orders[$day->toDateString()] ?? 0) . ' orders',
                ];
            })->values(),
        ]);
    }
}
