<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Support\Pricing;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = $this->filtered(Product::with(['images', 'labels'])->where('is_active', true)->wholesale(), $request);

        if ($request->has('image_search')) {
            // Closest matches first, in the order search by photo ranked them.
            $ids = session('image_search_ids', []);
            $query->whereIn('id', $ids ?: [0]);
            if (! $request->sort) {
                $query->reorder();
                foreach ($ids as $id) {
                    $query->orderByRaw('id = ? desc', [$id]);
                }
            }
        }

        return view('frontend.products.index', [
            'products' => $query->paginate(20)->withQueryString(),
            'currentCategory' => null,
            'filters' => $request->only(['search', 'image_search', 'min_price', 'max_price', 'brand', 'tag', 'collection', 'sort']),
            'filterOptions' => $this->filterOptions(),
            'imageSearchFile' => session('image_search_file'),
            'suggestions' => app(\App\Services\RecommendationService::class)->suggestions(),
        ]);
    }

    public function indexByCategory(Request $request, Category $category)
    {
        $category->load('subCategories');

        $query = Product::with(['images', 'labels'])->where('is_active', true)->wholesale()->where('category_id', $category->id);

        if ($request->filled('sub')) {
            $subParam = $request->sub;
            $subCategory = $category->subCategories->first(function ($s) use ($subParam) {
                return $s->slug === $subParam || (is_numeric($subParam) && $s->id === (int) $subParam);
            });

            if ($subCategory) {
                $query->where('sub_category_id', $subCategory->id);
            }
        }

        return view('frontend.products.index', [
            'products' => $this->filtered($query, $request)->paginate(20)->withQueryString(),
            'currentCategory' => $category,
            'filters' => $request->only(['search', 'sub', 'min_price', 'max_price', 'brand', 'tag', 'collection', 'sort']),
            'filterOptions' => $this->filterOptions($category->id),
            'imageSearchFile' => null,
            'suggestions' => app(\App\Services\RecommendationService::class)->suggestions($category->id),
        ]);
    }

    public function show(Product $product)
    {
        // Customers get a 404 for a hidden product; staff who manage products can preview it.
        $isPreview = ! $product->is_active || ! $product->is_wholesale;
        $staff = auth('admin')->user();
        abort_if($isPreview && ! ($staff?->is_active && $staff->hasAnyPermission(['catalog'])), 404);

        $product->load(['category', 'subCategory', 'variants', 'images', 'seller', 'sellers', 'brand', 'labels', 'tags', 'options', 'specTable']);

        // Track recently viewed products for History and AI suggestions
        if (! $isPreview) {
            app(\App\Services\RecommendationService::class)->trackView($product->id);
        }

        $user = auth()->user();
        $reviews = $product->reviews()->where('status', 'approved')->latest()->get();
        $customerReviews = $reviews->where('source', \App\Models\Review::SOURCE_CUSTOMER)->values(); // the only ones counted in ratings
        $hasPurchased = \App\Models\Review::hasPurchased($user, $product);

        return view('frontend.products.show', [
            'product' => $product,
            'isPreview' => $isPreview,
            'relatedProducts' => Product::where('is_active', true)
                ->wholesale()
                ->where('category_id', $product->category_id)
                ->where('id', '!=', $product->id)
                ->with('images')
                ->latest()
                ->take(5)
                ->get(),
            'pricing' => Pricing::unitPrice($product, $product->variants->first(), 1, $user),
            'variantPrices' => $product->variants->mapWithKeys(fn ($v) => [$v->id => Pricing::unitPrice($product, $v, 1, $user)['price']]),
            'flashSale' => Pricing::flashSaleFor($product),
            'wholesaleTiers' => Pricing::wholesaleTiers($product, $user),
            'reviews' => $reviews,
            'customerReviews' => $customerReviews,
            'ratingCounts' => $customerReviews->countBy('rating'),
            'hasPurchased' => $hasPurchased,
            'canReview' => $hasPurchased && ! $product->reviews()->where('user_id', $user->id)->exists(),
        ]);
    }

    public function searchSuggestions(Request $request)
    {
        $search = $request->query('search', '');
        if (strlen($search) < 2) {
            return response()->json(['products' => []]);
        }

        $products = Product::where('is_active', true)
            ->wholesale()
            ->where('title', 'like', "%{$search}%")
            ->with('images')
            ->latest()
            ->take(6)
            ->get()
            ->map(function ($p) {
                return [
                    'id'    => $p->id,
                    'title' => $p->title,
                    'slug'  => $p->slug,
                    'price' => $p->base_price,
                    'image' => $p->primary_image_url
                ];
            });

        return response()->json(['products' => $products]);
    }

    public function imageSearch(Request $request)
    {
        $request->validate([
            'image' => 'required|image|max:10240',
        ], [
            'image.required' => 'Choose a photo to search with.',
            'image.image'    => 'Search by photo works with JPG, PNG, WebP or GIF images.',
            'image.max'      => 'That photo is too large — please use one under 10 MB.',
        ]);

        $ids = \App\Support\ImageSearch::similar($request->file('image')->get());
        if ($ids === null) {
            return back()->withErrors(['image' => 'That file could not be read as an image.']);
        }

        // Kept for the session so the results survive paging and filtering.
        session([
            'image_search_ids' => $ids,
            'image_search_file' => $request->file('image')->getClientOriginalName(),
        ]);

        return redirect()->route('products', ['image_search' => '1']);
    }

    public function contactSeller(Request $request, Product $product)
    {
        abort_unless($product->is_active, 404);

        $request->validate([
            'customer_name'  => 'required|string|max:255',
            'customer_email' => 'required|email|max:255',
            'customer_phone' => 'nullable|string|max:100',
        ]);

        $inquiry = \App\Models\SellerInquiry::create([
            'user_id'        => auth()->id(),
            'customer_name'  => $request->customer_name,
            'customer_email' => $request->customer_email,
            'customer_phone' => $request->customer_phone,
            'product_id'     => $product->id,
            'status'         => 'pending'
        ]);

        $sellers = $product->sellers;
        if ($sellers->isEmpty()) {
            $defaultSeller = \App\Models\Seller::first();
            if ($defaultSeller) {
                $sellers = collect([$defaultSeller]);
            }
        }

        foreach ($sellers as $seller) {
            \App\Models\Notification::create([
                'seller_id'         => $seller->id,
                'seller_inquiry_id' => $inquiry->id,
                'title'             => 'New Inquiry: ' . $product->title,
                'message'           => "Customer {$request->customer_name} wants to contact you about {$product->title}. Click to claim this contact inquiry.",
                'icon'              => 'Bell',
                'color'             => 'text-teal-600',
                'bg'                => 'bg-teal-50',
                'is_read'           => false
            ]);
        }

        return back()->with('success', 'Inquiry sent. A representative seller will contact you shortly.');
    }

    /** Search, price, brand, tag and collection filters plus sorting, shared by both listings. */
    private function filtered($query, Request $request)
    {
        return $query
            ->when($request->filled('search'), fn ($q) => $q->where('title', 'like', '%' . $request->search . '%'))
            ->when(is_numeric($request->min_price), fn ($q) => $q->where('base_price', '>=', (float) $request->min_price))
            ->when(is_numeric($request->max_price), fn ($q) => $q->where('base_price', '<=', (float) $request->max_price))
            ->when($request->filled('brand'), fn ($q) => $q->whereHas('brand', fn ($q) => $q->where('slug', $request->brand)))
            ->when($request->filled('tag'), fn ($q) => $q->whereHas('tags', fn ($q) => $q->where('slug', $request->tag)))
            ->when($request->filled('collection'), fn ($q) => $q->whereHas('collections', fn ($q) => $q->where('slug', $request->collection)))
            ->when($request->sort, fn ($q, $sort) => match ($sort) {
                'price_asc' => $q->orderBy('base_price'),
                'price_desc' => $q->orderByDesc('base_price'),
                'popular' => $q->orderByDesc('sold'),
                'rating' => $q->orderByDesc('rating'),
                default => $q->latest(),
            }, fn ($q) => $q->latest());
    }

    /** Price bands spread over the real price range, and the brands on sale. */
    private function filterOptions(?int $categoryId = null): array
    {
        $products = Product::where('is_active', true)->wholesale()->when($categoryId, fn ($q) => $q->where('category_id', $categoryId));
        $min = (float) (clone $products)->min('base_price');
        $max = (float) (clone $products)->max('base_price');

        $bands = [];
        if ($max > 0) {
            $step = max(1, $this->niceStep(($max - $min) / 5));
            for ($from = floor($min / $step) * $step; $from < $max && count($bands) < 6; $from += $step) {
                $bands[] = ['min' => $from, 'max' => $from + $step, 'label' => \App\Support\Money::format($from) . ' - ' . \App\Support\Money::format($from + $step)];
            }
        }

        return [
            'priceBands' => $bands,
            'brands' => \App\Models\Brand::where('is_active', true)
                ->whereHas('products', fn ($q) => $q->where('is_active', true)->wholesale()->when($categoryId, fn ($q) => $q->where('category_id', $categoryId)))
                ->orderBy('name')->get(['name', 'slug']),
        ];
    }

    private function niceStep(float $raw): float
    {
        if ($raw <= 0) {
            return 100;
        }
        $magnitude = 10 ** floor(log10($raw));
        foreach ([1, 2, 5, 10] as $factor) {
            if ($raw <= $factor * $magnitude) {
                return $factor * $magnitude;
            }
        }

        return 10 * $magnitude;
    }
}
