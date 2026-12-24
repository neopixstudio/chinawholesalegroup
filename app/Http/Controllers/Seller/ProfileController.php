<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Media;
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
        $seller = Auth::guard('seller')->user();

        return Inertia::render('seller/Profile', [
            'profile' => $seller->only(['name', 'email', 'phone', 'store_name', 'description', 'payout_method', 'payout_details', 'slug']) + [
                'store_logo' => $seller->store_logo ? (str_starts_with($seller->store_logo, 'http') || str_starts_with($seller->store_logo, '/') ? $seller->store_logo : asset('storage/' . $seller->store_logo)) : null,
                'rate' => $seller->rate(),
                'verified' => $seller->isVerified(),
            ],
            'payoutMethods' => PaymentMethod::orderBy('sort_order')->pluck('name', 'code'),
        ]);
    }

    public function update(Request $request)
    {
        $seller = Auth::guard('seller')->user();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'store_name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'store_logo' => ['nullable', 'image', 'max:5120'],
            'payout_method' => ['nullable', Rule::in(PaymentMethod::pluck('code')->all())],
            'payout_details' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($request->hasFile('store_logo')) {
            $validated['store_logo'] = Media::storeUpload($request->file('store_logo'), 'stores')->path;
        } else {
            unset($validated['store_logo']);
        }

        $seller->update($validated);

        return back()->with('success', 'Store profile saved.');
    }

    public function password(Request $request)
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password:seller'],
            'password' => ['required', 'confirmed', 'max:255', Password::defaults()],
        ]);

        Auth::guard('seller')->user()->update(['password' => $validated['password']]);

        return back()->with('success', 'Password changed.');
    }
}
