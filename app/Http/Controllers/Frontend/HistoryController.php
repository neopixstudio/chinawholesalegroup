<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Support\Facades\Session;

/** Products the visitor viewed recently, newest first. */
class HistoryController extends Controller
{
    public function index()
    {
        $ids = Session::get('recently_viewed', []);
        $products = Product::with('images')->where('is_active', true)->whereIn('id', $ids)->get()
            ->sortBy(fn ($product) => array_search($product->id, $ids))->values();

        return view('frontend.history', ['products' => $products]);
    }

    public function clear()
    {
        Session::forget('recently_viewed');

        return back();
    }
}
