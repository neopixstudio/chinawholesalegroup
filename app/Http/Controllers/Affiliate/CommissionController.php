<?php

namespace App\Http\Controllers\Affiliate;

use App\Http\Controllers\Controller;
use App\Marketplace\Commissions;
use App\Models\AffiliateCommission;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

/** Commissions on referred orders. The buyer stays anonymous: no name, contact or full order number. */
class CommissionController extends Controller
{
    public function index()
    {
        $affiliate = Auth::guard('affiliate')->user();

        return Inertia::render('affiliate/Commissions', [
            'balance' => Commissions::affiliateBalance($affiliate),
            'rate' => $affiliate->rate(),
            'commissions' => $affiliate->commissions()->with('order:id,order_number,created_at')->latest('id')->paginate(25)
                ->through(fn (AffiliateCommission $commission) => [
                    'id' => $commission->id,
                    'order_ref' => '…' . substr((string) $commission->order?->order_number, -4),
                    'ordered_at' => $commission->order?->created_at?->toIso8601String(),
                    'base' => $commission->base,
                    'rate' => $commission->rate,
                    'amount' => $commission->amount,
                    'status' => $commission->display_status,
                    'available_at' => $commission->available_at?->toIso8601String(),
                ]),
        ]);
    }
}
