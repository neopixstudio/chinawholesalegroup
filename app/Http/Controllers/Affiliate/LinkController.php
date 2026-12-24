<?php

namespace App\Http\Controllers\Affiliate;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

/** Referral links: the affiliate's code added to the shop's home page or any live product. */
class LinkController extends Controller
{
    public function index()
    {
        $affiliate = Auth::guard('affiliate')->user();

        return Inertia::render('affiliate/Links', [
            'code' => $affiliate->code,
            'homeLink' => url('/') . '?ref=' . $affiliate->code,
            'approved' => $affiliate->isApproved(),
        ]);
    }

    public function products(Request $request)
    {
        $code = Auth::guard('affiliate')->user()->code;
        $search = trim((string) $request->query('search'));

        $products = Product::where('is_active', true)->wholesale()
            ->when($search !== '', fn ($q) => $q->where('title', 'like', "%{$search}%"))
            ->with(['images' => fn ($q) => $q->orderByDesc('is_primary')])
            ->latest('id')
            ->limit(20)
            ->get()
            ->map(fn (Product $product) => [
                'id' => $product->id,
                'title' => $product->title,
                'image' => $product->images->first()?->image_url,
                'price' => (float) $product->base_price,
                'link' => route('product.show', $product->slug) . '?ref=' . $code,
            ]);

        return response()->json(['products' => $products]);
    }
}
