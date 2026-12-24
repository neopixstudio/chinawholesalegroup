<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Marketplace\Commissions;
use App\Marketplace\Payouts;
use App\Models\PaymentMethod;
use App\Models\SellerWithdrawal;
use App\Support\MarketplaceSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class WithdrawalController extends Controller
{
    public function index()
    {
        $seller = Auth::guard('seller')->user();

        return Inertia::render('seller/withdrawals/Index', [
            'balance' => Commissions::sellerBalance($seller),
            'minimum' => MarketplaceSettings::minPayout(),
            'payout' => [
                'method' => PaymentMethod::where('code', $seller->payout_method)->value('name') ?? $seller->payout_method,
                'details' => $seller->payout_details,
            ],
            'canRequest' => $seller->isVerified() && filled($seller->payout_details),
            'withdrawals' => $seller->withdrawals()->latest('id')->paginate(20)->through(fn (SellerWithdrawal $w) => [
                'id' => $w->id,
                'amount' => (float) $w->amount,
                'fee' => (float) $w->fee,
                'method' => $w->payment_channel,
                'transaction_id' => $w->transaction_id,
                'status' => $w->status,
                'notes' => $w->notes,
                'requested_at' => $w->created_at?->toIso8601String(),
            ]),
        ]);
    }

    public function store(Request $request)
    {
        $seller = Auth::guard('seller')->user();
        $validated = $request->validate(['amount' => ['required', 'numeric', 'gt:0', 'max:100000000']]);

        if (! $seller->isVerified()) {
            throw ValidationException::withMessages(['amount' => 'Your store must be verified before you can withdraw.']);
        }
        if (blank($seller->payout_details)) {
            throw ValidationException::withMessages(['amount' => 'Add your payout details in Store profile first.']);
        }

        Payouts::requestSeller($seller, (float) $validated['amount']);

        return back()->with('success', 'Withdrawal requested. We will let you know once it is paid.');
    }
}
