<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Wishlist;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;

class WishlistService
{
    /** Toggle a product in wishlist. Returns true if added, false if removed. */
    public function toggle(int $productId): bool
    {
        if (Auth::check()) {
            return $this->dbToggle(Auth::user(), $productId);
        }
        return $this->sessionToggle($productId);
    }

    public function remove(int $productId): void
    {
        if (Auth::check()) {
            Wishlist::where('user_id', Auth::id())->where('product_id', $productId)->delete();
        } else {
            $this->sessionRemove($productId);
        }
    }

    /** Get paginated wishlist items. */
    public function items(int $perPage = 20)
    {
        if (Auth::check()) {
            $items = Wishlist::where('user_id', Auth::id())
                ->whereHas('product')
                ->with(['product' => fn ($q) => $q->with('images')])
                ->latest()
                ->paginate($perPage);

            // Map standard format
            $items->getCollection()->transform(function (Wishlist $w) {
                return [
                    'id'         => (string) $w->id,
                    'product_id' => $w->product_id,
                    'product'    => [
                        'id'            => $w->product->id,
                        'title'         => $w->product->title,
                        'slug'          => $w->product->slug,
                        'base_price'    => $w->product->base_price,
                        'original_price'=> $w->product->original_price,
                        'primary_image' => $w->product->primary_image_url,
                    ],
                ];
            });

            return $items;
        }

        // Session path
        $productIds = Session::get('wishlist', []);
        if (empty($productIds)) {
            return $this->paginate([], $perPage);
        }

        $products = Product::with('images')
            ->whereIn('id', $productIds)
            ->get()
            ->keyBy('id');

        $formatted = [];
        foreach ($productIds as $pId) {
            $product = $products->get($pId);
            if (!$product) continue;

            $formatted[] = [
                'id'         => (string) $product->id, // Use string representation
                'product_id' => $product->id,
                'product'    => [
                    'id'            => $product->id,
                    'title'         => $product->title,
                    'slug'          => $product->slug,
                    'base_price'    => $product->base_price,
                    'original_price'=> $product->original_price,
                    'primary_image' => $product->primary_image_url,
                ],
            ];
        }

        return $this->paginate($formatted, $perPage);
    }

    /** Total wishlisted items. */
    public function count(): int
    {
        if (Auth::check()) {
            return Wishlist::where('user_id', Auth::id())->count();
        }
        return count(Session::get('wishlist', []));
    }

    /** Array of all wishlisted product IDs. */
    public function ids(): array
    {
        if (Auth::check()) {
            return Wishlist::where('user_id', Auth::id())->pluck('product_id')->toArray();
        }
        return Session::get('wishlist', []);
    }

    /** Merge session wishlist into database on user login. */
    public function mergeSessionIntoDb(User $user): void
    {
        $sessionWishlist = Session::get('wishlist', []);
        if (empty($sessionWishlist)) {
            return;
        }

        foreach ($sessionWishlist as $productId) {
            Wishlist::firstOrCreate([
                'user_id'    => $user->id,
                'product_id' => $productId,
            ]);
        }

        Session::forget('wishlist');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Helpers
    // ─────────────────────────────────────────────────────────────────────────

    private function dbToggle(User $user, int $productId): bool
    {
        $item = Wishlist::where('user_id', $user->id)
            ->where('product_id', $productId)
            ->first();

        if ($item) {
            $item->delete();
            return false;
        }

        Wishlist::create([
            'user_id'    => $user->id,
            'product_id' => $productId
        ]);
        return true;
    }

    private function sessionToggle(int $productId): bool
    {
        $list = Session::get('wishlist', []);
        $idx  = array_search($productId, $list);

        if ($idx !== false) {
            unset($list[$idx]);
            Session::put('wishlist', array_values($list));
            return false;
        }

        $list[] = $productId;
        Session::put('wishlist', array_values($list));
        return true;
    }

    private function sessionRemove(int $productId): void
    {
        $list = Session::get('wishlist', []);
        $idx  = array_search($productId, $list);

        if ($idx !== false) {
            unset($list[$idx]);
            Session::put('wishlist', array_values($list));
        }
    }

    private function paginate(array $items, int $perPage)
    {
        $page = Paginator::resolveCurrentPage() ?: 1;
        $collection = collect($items);
        
        $paginator = new LengthAwarePaginator(
            $collection->forPage($page, $perPage)->values(),
            $collection->count(),
            $perPage,
            $page,
            ['path' => Paginator::resolveCurrentPath()]
        );

        return $paginator;
    }
}
