<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Seller;
use App\Models\StoreMessage;
use Illuminate\Http\Request;

/** A vendor's public storefront and its contact form. */
class StoreController extends Controller
{
    public function show(Seller $seller)
    {
        abort_unless($seller->store_status === 'published' && $seller->verified_at, 404);

        return view('frontend.store', [
            'seller' => $seller,
            'products' => $seller->products()->where('is_active', true)->with('images')->latest()->paginate(20),
        ]);
    }

    public function message(Request $request, Seller $seller)
    {
        abort_unless($seller->store_status === 'published' && $seller->verified_at, 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'message' => ['required', 'string', 'max:3000'],
        ]);

        StoreMessage::create($validated + ['seller_id' => $seller->id, 'user_id' => $request->user()?->id]);

        return back()->with('success', 'Message sent to ' . $seller->store_name . '.');
    }
}
