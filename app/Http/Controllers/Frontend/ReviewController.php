<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    /** Reviews are held for moderation under Marketing → Reviews. */
    public function store(Request $request, Product $product)
    {
        $user = $request->user();
        $validated = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['required', 'string', 'max:2000'],
        ]);

        if (! Review::hasPurchased($user, $product)) {
            return back()->withErrors(['comment' => 'Only customers who have received this product can review it.']);
        }

        if (Review::where('product_id', $product->id)->where('user_id', $user->id)->exists()) {
            return back()->withErrors(['comment' => 'You have already reviewed this product.']);
        }

        Review::create($validated + [
            'product_id' => $product->id,
            'user_id' => $user->id,
            'source' => Review::SOURCE_CUSTOMER,
            'verified_purchase' => true,
            'customer_name' => $user->name,
            'status' => 'pending',
        ]);

        return back()->with('success', 'Thanks! Your review will appear once it is approved.');
    }
}
