<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\FlashSale;
use App\Models\Product;
use App\Models\ProductCollection;
use App\Models\Slider;
use App\Models\VideoCarousel;

class HomeController extends Controller
{
    public function index()
    {
        $categories = Category::with('subCategories')->get();
        
        $products = Product::with(['images', 'labels'])
            ->where('is_active', true)
            ->wholesale()
            ->latest()
            ->take(12)
            ->get();

        // Special deal sections: top 4 categories, each with 4 recent products
        $specialDealCategories = Category::with(['products' => function ($q) {
            $q->where('is_active', true)->wholesale()->with('images')->latest()->take(4);
        }])->take(4)->get();

        $sliders = Slider::where('is_active', true)
            ->orderBy('order')
            ->get();

        $videos = VideoCarousel::where('is_active', true)
            ->orderBy('order')
            ->get();

        // Running flash sales with their products (sale price on the pivot).
        $flashSales = FlashSale::where('is_active', true)->where('starts_at', '<=', now())->where('ends_at', '>', now())
            ->with(['products' => fn ($q) => $q->where('is_active', true)->wholesale()->with('images')])
            ->orderBy('ends_at')->get()->filter(fn ($sale) => $sale->products->isNotEmpty());

        $collections = ProductCollection::where('is_active', true)->where('is_featured', true)
            ->with(['products' => fn ($q) => $q->where('is_active', true)->wholesale()->with(['images', 'labels'])->latest()->take(10)])
            ->get()->filter(fn ($collection) => $collection->products->isNotEmpty());

        return view('frontend.home', [
            'flashSales'            => $flashSales,
            'collections'           => $collections,
            'categories'            => $categories,
            'products'              => $products,
            'sliders'               => $sliders,
            'specialDealCategories' => $specialDealCategories,
            'videos'                => $videos,
        ]);
    }
}
