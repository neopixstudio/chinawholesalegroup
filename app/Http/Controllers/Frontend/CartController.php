<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\CartService;
use App\Support\Delivery;
use App\Support\Pricing;
use App\Support\ProductOptions;
use App\Support\Tracking;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CartController extends Controller
{
    public function __construct(private CartService $cart) {}

    public function index()
    {
        $items   = $this->cart->items();
        $summary = $this->cart->buildSummary($items);

        return view('frontend.cart', [
            'cartItems' => $items,
            'summary'   => $summary,
        ]);
    }

    public function add(Request $request)
    {
        $request->validate([
            'product_id'      => ['required', Rule::exists('products', 'id')->whereNull('deleted_at')->where('is_active', true)->where('is_wholesale', true)],
            // A variant must belong to the product, or its price would be charged for another product.
            'variant_id'      => ['nullable', Rule::exists('product_variants', 'id')->where('product_id', $request->integer('product_id'))],
            'quantity'        => 'required|integer|min:1|max:999',
            'shipping_method' => 'nullable|in:air,sea,local',
            'options'         => 'nullable|array',
        ], [
            'product_id.exists' => 'This product is no longer available.',
            'variant_id.exists' => 'Choose one of this product\'s options.',
        ]);

        $product = Product::with('options')->where('is_wholesale', true)->findOrFail($request->integer('product_id'));
        $variant = $request->filled('variant_id') ? ProductVariant::find($request->integer('variant_id')) : null;
        $options = ProductOptions::resolve($product, $request->input('options', []));

        $this->ensureMinimum($product, (int) $request->quantity);

        $inCart = $this->cart->quantityOf($product->id, $variant?->id, $options);
        $this->ensureInStock($product, $variant, $inCart + (int) $request->quantity, 'quantity');

        $this->cart->add($product->id, $variant?->id, (int) $request->quantity, Delivery::method($product, $request->shipping_method), $options);

        $unit = Pricing::unitPrice($product, $variant, (int) $request->quantity, $request->user())['price'];
        $item = Tracking::item($product, $variant, (int) $request->quantity, $unit);
        Tracking::flash('add_to_cart', Tracking::ecommerce([$item]));

        if ($request->boolean('buy_now')) {
            return redirect()->route('cart');
        }

        return back()->with('success', 'Item added to cart.');
    }

    public function update(Request $request, string $rowId)
    {
        $request->validate([
            'quantity'        => 'nullable|integer|min:1|max:999',
            'shipping_method' => 'nullable|in:air,sea',
        ]);

        if ($request->filled('quantity') && ($line = collect($this->cart->items())->firstWhere('rowId', $rowId))) {
            $product = Product::find((int) $line['product_id']);

            if ($product) {
                $this->ensureMinimum($product, (int) $request->quantity);
            }

            $this->ensureInStock($product, $line['variant_id'] ? ProductVariant::find((int) $line['variant_id']) : null, (int) $request->quantity, 'quantity');
        }

        $updated = $this->cart->update(
            $rowId,
            $request->filled('quantity')        ? (int) $request->quantity        : null,
            $request->filled('shipping_method') ? $request->shipping_method : null,
        );

        if (!$updated) {
            return back()->withErrors(['error' => 'Cart item not found.']);
        }

        return back()->with('success', 'Cart updated.');
    }

    /** Wholesale orders start at the product's minimum quantity. */
    private function ensureMinimum(Product $product, int $quantity): void
    {
        $minimum = $product->minOrderQuantity();

        if ($quantity < $minimum) {
            throw ValidationException::withMessages([
                'quantity' => "The minimum order for this item is {$minimum}.",
            ]);
        }
    }

    private function ensureInStock(?Product $product, ?ProductVariant $variant, int $quantity, string $field): void
    {
        $available = CartService::available($product, $variant);
        if ($quantity > $available) {
            throw ValidationException::withMessages([$field => $available > 0
                ? "Only {$available} of this item " . ($available === 1 ? 'is' : 'are') . ' in stock.'
                : 'This item is out of stock.']);
        }
    }

    public function remove(string $rowId)
    {
        if ($line = collect($this->cart->items())->firstWhere('rowId', $rowId)) {
            Tracking::flash('remove_from_cart', Tracking::ecommerce([Tracking::cartItem($line)]));
        }

        $this->cart->remove($rowId);

        return back()->with('success', 'Item removed from cart.');
    }
}
