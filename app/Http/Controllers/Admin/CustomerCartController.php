<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\RunsBulkActions;
use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CustomerCartController extends Controller
{
    use RunsBulkActions;

    public function index(Request $request)
    {
        if (!$request->ajax() || $request->header('X-Inertia')) {
            return Inertia::render('admin/carts/Index');
        }

        $users = User::query()
            ->whereHas('cartItems')
            ->when($request->filled('search'), fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', "%{$request->search}%")->orWhere('email', 'like', "%{$request->search}%")))
            ->with(['cartItems' => fn ($q) => $q->latest('updated_at'), 'cartItems.product:id,title,slug,base_price', 'cartItems.variant:id,name,price'])
            ->withMax('cartItems', 'updated_at')
            ->orderByDesc('cart_items_max_updated_at')
            ->paginate(15, ['id', 'name', 'email'])
            ->withQueryString();

        $users->setCollection($users->getCollection()->map(function ($user) {
            $items = $user->cartItems->map(fn ($item) => [
                'id' => $item->id,
                'title' => $item->product?->title ?? 'Deleted product',
                'variant' => $item->variant?->name,
                'quantity' => $item->quantity,
                'shipping_method' => $item->shipping_method,
                'unit_price' => (float) ($item->variant?->price ?? $item->product?->base_price ?? 0),
            ])->map(fn ($item) => $item + ['subtotal' => $item['unit_price'] * $item['quantity']]);

            return [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'items' => $items,
                'quantity' => $items->sum('quantity'),
                'total' => $items->sum('subtotal'),
                'updated_at' => $user->cart_items_max_updated_at,
            ];
        }));

        return response()->json([
            'carts' => $users,
            'summary' => [
                'carts' => CartItem::distinct('user_id')->count('user_id'),
                'items' => (int) CartItem::sum('quantity'),
            ],
        ]);
    }

    public function destroy(User $user)
    {
        $user->cartItems()->delete();

        return response()->json(['message' => 'Cart cleared.']);
    }

    public function destroyItem(CartItem $item)
    {
        $item->delete();

        return response()->json(['message' => 'Item removed from cart.']);
    }

    /** Bulk action on the carts ticked in the list. */
    public function bulk(Request $request)
    {
        return $this->runBulk($request, fn ($ids) => User::findMany($ids), [
            'clear' => ['emptied', function (User $user) {
                $user->cartItems()->delete();
            }],
        ], 'cart');
    }
}
