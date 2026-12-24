<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Services\WishlistService;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    public function __construct(private WishlistService $wishlist) {}

    /** Display all wishlist items. */
    public function index()
    {
        return view('frontend.wishlist', [
            'items' => $this->wishlist->items(20),
        ]);
    }

    /** Toggle: add if not present, remove if already in wishlist. */
    public function toggle(Request $request)
    {
        $request->validate([
            'product_id' => ['required', 'integer', \Illuminate\Validation\Rule::exists('products', 'id')->whereNull('deleted_at')->where('is_active', true)->where('is_wholesale', true)],
        ]);

        $wishlisted = $this->wishlist->toggle($request->product_id);

        if ($wishlisted && ($product = \App\Models\Product::find($request->product_id))) {
            $item = \App\Support\Tracking::item($product, null, 1, \App\Support\Pricing::unitPrice($product, null, 1, $request->user())['price']);
            \App\Support\Tracking::flash('add_to_wishlist', \App\Support\Tracking::ecommerce([$item]));
        }

        return back()->with([
            'wishlisted'     => $wishlisted,
            'wishlist_count' => $this->wishlist->count(),
        ]);
    }

    /** Remove a specific wishlist entry. */
    public function remove(\App\Models\Product $product)
    {
        $this->wishlist->remove($product->id);

        return back()->with('success', 'Removed from wishlist.');
    }
}
