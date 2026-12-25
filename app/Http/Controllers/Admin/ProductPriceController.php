<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\RunsBulkActions;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ProductPriceController extends Controller
{
    use RunsBulkActions;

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

    /** Raises or lowers the prices of the ticked products, and of their variants, by a percentage. */
    public function bulk(Request $request)
    {
        $change = function (Product $product, $percent) {
            $new = fn ($price) => round((float) $price * (1 + $percent / 100), 2);
            $tooHigh = fn ($price, $original) => $original !== null && (float) $original < $new($price);

            if ($tooHigh($product->base_price, $product->original_price)
                || $product->variants->contains(fn ($variant) => $tooHigh($variant->price, $variant->original_price))) {
                return 'The new price would be above the compare-at price.';
            }

            $product->update(['base_price' => $new($product->base_price)]);
            $product->variants->each(fn ($variant) => $variant->update(['price' => $new($variant->price)]));
        };

        return $this->runBulk($request, fn ($ids) => Product::with('variants')->findMany($ids), [
            'change_price' => ['repriced', $change, ['required', 'numeric', 'between:-90,500', 'not_in:0']],
        ], 'product');
    }
}
