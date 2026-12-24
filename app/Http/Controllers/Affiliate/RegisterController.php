<?php

namespace App\Http\Controllers\Affiliate;

use App\Http\Controllers\Controller;
use App\Models\Affiliate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;

/** Anyone can apply to the affiliate programme; an admin approves them before they earn. */
class RegisterController extends Controller
{
    public function create()
    {
        return Inertia::render('affiliate/auth/Register');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:affiliates,email'],
            'phone' => ['required', 'string', 'max:30'],
            'website' => ['nullable', 'url', 'max:255'],
            'promo_method' => ['nullable', 'string', 'max:500'],
            'password' => ['required', 'confirmed', 'max:255', Password::defaults()],
        ]);

        $affiliate = Affiliate::create($validated + ['status' => 'pending', 'code' => Affiliate::generateCode($validated['name'])]);

        Auth::guard('affiliate')->login($affiliate);
        $request->session()->regenerate();

        return redirect()->route('affiliate.dashboard');
    }
}
