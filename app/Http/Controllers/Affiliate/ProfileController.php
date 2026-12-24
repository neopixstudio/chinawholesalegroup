<?php

namespace App\Http\Controllers\Affiliate;

use App\Http\Controllers\Controller;
use App\Models\PaymentMethod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;

class ProfileController extends Controller
{
    public function edit()
    {
        $affiliate = Auth::guard('affiliate')->user();

        return Inertia::render('affiliate/Profile', [
            'profile' => $affiliate->only(['name', 'email', 'phone', 'website', 'promo_method', 'payout_method', 'payout_details', 'code', 'status']) + ['rate' => $affiliate->rate()],
            'payoutMethods' => PaymentMethod::orderBy('sort_order')->pluck('name', 'code'),
        ]);
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'website' => ['nullable', 'url', 'max:255'],
            'promo_method' => ['nullable', 'string', 'max:500'],
            'payout_method' => ['nullable', Rule::in(PaymentMethod::pluck('code')->all())],
            'payout_details' => ['nullable', 'string', 'max:1000'],
        ]);

        Auth::guard('affiliate')->user()->update($validated);

        return back()->with('success', 'Profile saved.');
    }

    public function password(Request $request)
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password:affiliate'],
            'password' => ['required', 'confirmed', 'max:255', Password::defaults()],
        ]);

        Auth::guard('affiliate')->user()->update(['password' => $validated['password']]);

        return back()->with('success', 'Password changed.');
    }
}
