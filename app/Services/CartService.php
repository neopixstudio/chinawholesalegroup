<?php

namespace App\Services;

use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use App\Support\Delivery;
use App\Support\Pricing;
use App\Support\ProductOptions;

class CartService
{
    // ─────────────────────────────────────────────────────────────────────────
    // Public API
    // ─────────────────────────────────────────────────────────────────────────

    /** Add or increment an item. */
    public function add(int $productId, ?int $variantId, int $quantity, string $shippingMethod, array $options = []): void
    {
        // The same product with different options is a separate row.
        $options = $options ?: null;
        if (Auth::check()) {
            $this->dbAdd(Auth::user(), $productId, $variantId, $quantity, $shippingMethod, $options);
        } else {
            $this->sessionAdd($productId, $variantId, $quantity, $shippingMethod, $options);
        }
    }

    /** Update quantity and/or shipping method for a row. */
    public function update(string $rowId, ?int $quantity, ?string $shippingMethod): bool
    {
        if (Auth::check()) {
            return $this->dbUpdate(Auth::user(), $rowId, $quantity, $shippingMethod);
        }
        return $this->sessionUpdate($rowId, $quantity, $shippingMethod);
    }

    /** Remove a row. */
    public function remove(string $rowId): void
    {
        if (Auth::check()) {
            $this->dbRemove(Auth::user(), $rowId);
        } else {
            $this->sessionRemove($rowId);
        }
    }

    /** Get enriched cart items for display. */
    public function items(): array
    {
        if (Auth::check()) {
            return $this->buildItemsFromDb(Auth::user());
        }
        return $this->buildItemsFromSession();
    }

    /**
     * How many of this exact line (product, variant and options) are already in the cart.
     *
     * @param  array<int, array<string, mixed>>|null  $options
     */
    public function quantityOf(int $productId, ?int $variantId, ?array $options = null): int
    {
        $rowId = self::makeRowId($productId, $variantId, $options ?: null);

        if (Auth::check()) {
            return (int) $this->dbFind(Auth::user(), $rowId)?->quantity;
        }

        return (int) (Session::get('cart', [])[$rowId]['quantity'] ?? 0);
    }

    /** Units that can still be sold: the variant's stock when one is chosen, else the product's. */
    public static function available(?Product $product, ?ProductVariant $variant = null): int
    {
        if (! $product || ! $product->is_active) {
            return 0;
        }

        return max(0, (int) ($variant ? $variant->stock : $product->stock));
    }

    /**
     * Locks each product and variant row, and returns the lines that ask for more than is
     * left. Call it in the transaction that places the order.
     *
     * @param  list<array<string, mixed>>  $lines
     * @return list<array{line: array<string, mixed>, available: int}>
     */
    public static function shortages(array $lines): array
    {
        $needed = [];
        foreach ($lines as $line) {
            $key = $line['variant_id'] ? 'v' . $line['variant_id'] : 'p' . $line['product_id'];
            $needed[$key] = ['line' => $line, 'quantity' => ($needed[$key]['quantity'] ?? 0) + (int) $line['quantity']];
        }

        $short = [];
        foreach ($needed as ['line' => $line, 'quantity' => $quantity]) {
            $product = Product::lockForUpdate()->find((int) $line['product_id']);
            $variant = $line['variant_id'] ? ProductVariant::lockForUpdate()->find((int) $line['variant_id']) : null;
            $available = self::available($product, $variant);

            if ($quantity > $available) {
                $short[] = ['line' => $line, 'available' => $available];
            }
        }

        return $short;
    }

    /** A line can be bought only while its product is on sale and its variant belongs to it. */
    private static function purchasable(?Product $product, ?int $variantId, ?ProductVariant $variant): bool
    {
        return $product && $product->is_active
            && ($variantId === null || ($variant && $variant->product_id === $product->id));
    }

    /** Total number of items (for navbar badge). */
    public function count(): int
    {
        if (Auth::check()) {
            return (int) CartItem::where('user_id', Auth::id())->sum('quantity');
        }
        return (int) collect(Session::get('cart', []))->sum('quantity');
    }

    /**
     * Merge session cart into DB for the given user (called on login).
     * Existing DB rows are incremented; new rows are inserted.
     */
    public function mergeSessionIntoDb(User $user): void
    {
        $sessionCart = Session::get('cart', []);

        if (empty($sessionCart)) {
            return;
        }

        foreach ($sessionCart as $row) {
            $this->dbAdd(
                $user,
                $row['product_id'],
                $row['variant_id'] ?? null,
                $row['quantity'],
                $row['shipping_method'],
                $row['options'] ?? null
            );
        }

        Session::forget('cart');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // DB storage helpers
    // ─────────────────────────────────────────────────────────────────────────

    private function dbAdd(User $user, int $productId, ?int $variantId, int $quantity, string $shippingMethod, ?array $options = null): void
    {
        $item = CartItem::where('user_id', $user->id)
            ->where('product_id', $productId)
            ->where('variant_id', $variantId)
            ->get()
            ->first(fn (CartItem $row) => ($row->options ?: null) == $options);

        if ($item) {
            $item->increment('quantity', $quantity);
            $item->update(['shipping_method' => $shippingMethod]);
        } else {
            CartItem::create([
                'user_id'         => $user->id,
                'product_id'      => $productId,
                'variant_id'      => $variantId,
                'options'         => $options,
                'quantity'        => $quantity,
                'shipping_method' => $shippingMethod,
            ]);
        }
    }

    private function dbUpdate(User $user, string $rowId, ?int $quantity, ?string $shippingMethod): bool
    {
        $item = $this->dbFind($user, $rowId);
        if (!$item) return false;

        if ($quantity !== null) $item->quantity        = $quantity;
        if ($shippingMethod !== null) $item->shipping_method = $shippingMethod;
        $item->save();

        return true;
    }

    private function dbRemove(User $user, string $rowId): void
    {
        $this->dbFind($user, $rowId)?->delete();
    }

    /** Rows are addressed by a hash of what is in them, never by their database id. */
    private function dbFind(User $user, string $rowId): ?CartItem
    {
        return CartItem::where('user_id', $user->id)->get()
            ->first(fn (CartItem $item) => self::makeRowId($item->product_id, $item->variant_id, $item->options ?: null) === $rowId);
    }

    private function buildItemsFromDb(User $user): array
    {
        $dbItems = CartItem::where('user_id', $user->id)
            ->with(['product.images', 'variant'])
            ->get();

        return $dbItems->filter(fn (CartItem $item) => self::purchasable($item->product, $item->variant_id, $item->variant))->map(function (CartItem $item) {
            $product   = $item->product;
            $variant   = $item->variant;
            $pricing   = Pricing::unitPrice($product, $variant, $item->quantity, Auth::user());
            $options   = $item->options;
            $unitPrice = round($pricing['price'] + ProductOptions::extra($options, $pricing['price']), 2);

            return [
                'rowId'           => self::makeRowId($item->product_id, $item->variant_id, $options ?: null),
                'product_id'      => $product->id,
                'variant_id'      => $item->variant_id,
                'options'         => $options,
                'quantity'        => $item->quantity,
                'shipping_method' => Delivery::method($product, $item->shipping_method),
                'delivery'        => Delivery::options($product),
                'unit_price'      => $unitPrice,
                'regular_price'   => round($pricing['regular'] + ProductOptions::extra($options, $pricing['regular']), 2),
                'price_source'    => $pricing['source'],
                'subtotal'        => round($unitPrice * $item->quantity, 2),
                'product'         => [
                    'id'            => $product->id,
                    'title'         => $product->title,
                    'slug'          => $product->slug,
                    'primary_image' => $product->primary_image_url,
                    'stock'         => $product->stock,
                ],
                'variant'         => $variant ? [
                    'id'    => $variant->id,
                    'name'  => $variant->name,
                    'stock' => $variant->stock,
                ] : null,
            ];
        })->values()->toArray();
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Session storage helpers
    // ─────────────────────────────────────────────────────────────────────────

    private function sessionAdd(int $productId, ?int $variantId, int $quantity, string $shippingMethod, ?array $options = null): void
    {
        $cart  = Session::get('cart', []);
        $rowId = self::makeRowId($productId, $variantId, $options);

        if (isset($cart[$rowId])) {
            $cart[$rowId]['quantity'] += $quantity;
            $cart[$rowId]['shipping_method'] = $shippingMethod;
        } else {
            $cart[$rowId] = [
                'product_id'      => $productId,
                'variant_id'      => $variantId,
                'options'         => $options,
                'quantity'        => $quantity,
                'shipping_method' => $shippingMethod,
            ];
        }

        Session::put('cart', $cart);
    }

    private function sessionUpdate(string $rowId, ?int $quantity, ?string $shippingMethod): bool
    {
        $cart = Session::get('cart', []);
        if (!isset($cart[$rowId])) return false;

        if ($quantity !== null)        $cart[$rowId]['quantity']        = $quantity;
        if ($shippingMethod !== null)  $cart[$rowId]['shipping_method'] = $shippingMethod;

        Session::put('cart', $cart);
        return true;
    }

    private function sessionRemove(string $rowId): void
    {
        $cart = Session::get('cart', []);
        unset($cart[$rowId]);
        Session::put('cart', $cart);
    }

    private function buildItemsFromSession(): array
    {
        $raw = Session::get('cart', []);
        if (empty($raw)) return [];

        $productIds = array_unique(array_column($raw, 'product_id'));
        $variantIds = array_filter(array_unique(array_column($raw, 'variant_id')));

        $products = Product::with('images')->whereIn('id', $productIds)->get()->keyBy('id');
        $variants = ProductVariant::whereIn('id', $variantIds)->get()->keyBy('id');

        $items = [];
        foreach ($raw as $rowId => $row) {
            $product = $products->get($row['product_id']);
            $variant = isset($row['variant_id']) ? $variants->get($row['variant_id']) : null;
            if (! self::purchasable($product, $row['variant_id'] ?? null, $variant)) continue;

            $pricing   = Pricing::unitPrice($product, $variant, (int) $row['quantity']);
            $options   = $row['options'] ?? null;
            $unitPrice = round($pricing['price'] + ProductOptions::extra($options, $pricing['price']), 2);

            $items[] = [
                'rowId'           => $rowId,
                'product_id'      => $product->id,
                'variant_id'      => $row['variant_id'] ?? null,
                'options'         => $options,
                'quantity'        => $row['quantity'],
                'shipping_method' => Delivery::method($product, $row['shipping_method'] ?? null),
                'delivery'        => Delivery::options($product),
                'unit_price'      => $unitPrice,
                'regular_price'   => round($pricing['regular'] + ProductOptions::extra($options, $pricing['regular']), 2),
                'price_source'    => $pricing['source'],
                'subtotal'        => round($unitPrice * $row['quantity'], 2),
                'product'         => [
                    'id'            => $product->id,
                    'title'         => $product->title,
                    'slug'          => $product->slug,
                    'primary_image' => $product->primary_image_url,
                    'stock'         => $product->stock,
                ],
                'variant'         => $variant ? [
                    'id'    => $variant->id,
                    'name'  => $variant->name,
                    'stock' => $variant->stock,
                ] : null,
            ];
        }

        return $items;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Shared helpers
    // ─────────────────────────────────────────────────────────────────────────

    public static function makeRowId(int $productId, ?int $variantId, ?array $options = null): string
    {
        return md5($productId . '_' . ($variantId ?? 'base') . ($options ? '_' . json_encode($options) : ''));
    }

    public function buildSummary(array $items): array
    {
        return Pricing::summary($items);
    }
}
