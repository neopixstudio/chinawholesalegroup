<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ProductPriceController extends Controller
{
    public function index(Request $request)
    {
        if (!$request->ajax() || $request->header('X-Inertia')) {
            return Inertia::render('admin/prices/Index');
        }

        $products = Product::with(['variants:id,product_id,name,sku,price,original_price', 'category:id,name'])
            ->when($request->filled('search'), fn ($q) => $q->where('title', 'like', "%{$request->search}%"))
            ->latest()
            ->paginate(20, ['id', 'title', 'category_id', 'base_price', 'original_price'])
            ->withQueryString();

        return response()->json(['products' => $products]);
    }

    public function updateProduct(Request $request, Product $product)
    {
        $product->update($this->validatePrices($request));

        return response()->json(['message' => 'Price updated.']);
    }

    public function updateVariant(Request $request, ProductVariant $variant)
    {
        $data = $this->validatePrices($request);
        $variant->update(['price' => $data['base_price'], 'original_price' => $data['original_price']]);

        return response()->json(['message' => 'Price updated.']);
    }

    private function validatePrices(Request $request): array
    {
        return $request->validate([
            'base_price' => ['required', 'numeric', 'min:0'],
            'original_price' => ['nullable', 'numeric', 'gte:base_price'],
        ], [
            'original_price.gte' => 'The compare-at price must be at least the selling price.',
        ]);
    }
}
