<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Seller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;

/** New sellers sign up themselves and wait for an admin to verify them. */
class RegisterController extends Controller
{
    public function create()
    {
        return Inertia::render('seller/auth/Register');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:sellers,email'],
            'phone' => ['required', 'string', 'max:30'],
            'store_name' => ['required', 'string', 'max:255'],
            'password' => ['required', 'confirmed', 'max:255', Password::defaults()],
        ]);

        $seller = Seller::create($validated);

        Auth::guard('seller')->login($seller);
        $request->session()->regenerate();

        return redirect()->route('seller.dashboard');
    }
}
