<?php

namespace App\Http\Controllers\Affiliate;

use App\Http\Controllers\Controller;
use App\Marketplace\Commissions;
use App\Marketplace\Payouts;
use App\Models\AffiliatePayout;
use App\Models\PaymentMethod;
use App\Support\MarketplaceSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class PayoutController extends Controller
{
    public function index()
    {
        $affiliate = Auth::guard('affiliate')->user();

        return Inertia::render('affiliate/Payouts', [
            'balance' => Commissions::affiliateBalance($affiliate),
            'minimum' => MarketplaceSettings::minPayout(),
            'payout' => [
                'method' => PaymentMethod::where('code', $affiliate->payout_method)->value('name') ?? $affiliate->payout_method,
                'details' => $affiliate->payout_details,
            ],
            'canRequest' => $affiliate->isApproved() && filled($affiliate->payout_details),
            'payouts' => $affiliate->payouts()->latest('id')->paginate(20)->through(fn (AffiliatePayout $p) => [
                'id' => $p->id,
                'amount' => $p->amount,
                'fee' => $p->fee,
                'method' => $p->payment_channel,
                'transaction_id' => $p->transaction_id,
                'status' => $p->status,
                'notes' => $p->notes,
                'requested_at' => $p->created_at?->toIso8601String(),
            ]),
        ]);
    }

    public function store(Request $request)
    {
        $affiliate = Auth::guard('affiliate')->user();
        $validated = $request->validate(['amount' => ['required', 'numeric', 'gt:0', 'max:100000000']]);

        if (! $affiliate->isApproved()) {
            throw ValidationException::withMessages(['amount' => 'Your affiliate account must be approved before you can withdraw.']);
        }
        if (blank($affiliate->payout_details)) {
            throw ValidationException::withMessages(['amount' => 'Add your payout details in Profile first.']);
        }

        Payouts::requestAffiliate($affiliate, (float) $validated['amount']);

        return back()->with('success', 'Payout requested. We will let you know once it is paid.');
    }
}
