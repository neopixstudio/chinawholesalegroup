<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Marketplace\Commissions;
use App\Models\SellerEarning;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class EarningController extends Controller
{
    public function index(Request $request)
    {
        $seller = Auth::guard('seller')->user();

        $earnings = $seller->earnings()
            ->with(['order:id,order_number,created_at', 'item:id,product_id,quantity', 'item.product:id,title'])
            ->when($request->filled('status'), fn ($q) => match ($request->string('status')->toString()) {
                'available' => $q->available(),
                'pending' => $q->upcoming(),
                default => $q->where('status', 'cancelled'),
            })
            ->latest('id')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (SellerEarning $earning) => [
                'id' => $earning->id,
                'order_number' => $earning->order?->order_number,
                'ordered_at' => $earning->order?->created_at?->toIso8601String(),
                'product_title' => $earning->item?->product?->title,
                'quantity' => (int) ($earning->item?->quantity ?? 0),
                'gross' => $earning->gross,
                'rate' => $earning->rate,
                'commission' => $earning->commission,
                'net' => $earning->net,
                'status' => $earning->display_status,
                'available_at' => $earning->available_at?->toIso8601String(),
            ]);

        return Inertia::render('seller/earnings/Index', [
            'balance' => Commissions::sellerBalance($seller),
            'rate' => $seller->rate(),
            'earnings' => $earnings,
            'filters' => $request->only('status'),
        ]);
    }
}
