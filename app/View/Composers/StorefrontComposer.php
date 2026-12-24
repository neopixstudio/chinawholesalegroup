<?php

namespace App\View\Composers;

use App\Models\Category;
use App\Models\Partner;
use App\Models\Setting;
use App\Services\CartService;
use App\Services\WishlistService;
use App\Support\Footer;
use App\Support\StoreSettings;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Shares the global storefront data (navigation, footer, badges) with every
 * storefront Blade view. Values are resolved once per request, no matter how
 * many views are rendered.
 */
class StorefrontComposer
{
    public function __construct(
        private Request $request,
        private CartService $cart,
        private WishlistService $wishlist,
    ) {}

    public function compose(View $view): void
    {
        $view->with($this->data());
    }

    private function data(): array
    {
        if (! $this->request->attributes->has('storefront')) {
            $settings = Setting::allAsArray();

            $this->request->attributes->set('storefront', [
                'globalCategories' => Category::with('subCategories')->get(),
                'siteSettings' => $settings,
                'footer' => Footer::fromSettings($settings),
                'store' => StoreSettings::all(),
                'unreadNotifications' => $this->unreadNotifications(),
                'cartCount' => $this->cart->count(),
                'wishlistCount' => $this->wishlist->count(),
                'wishlistedProductIds' => $this->wishlist->ids(),
                'globalPartners' => Partner::where('is_active', true)->orderBy('order')->get(),
            ]);
        }

        return $this->request->attributes->get('storefront');
    }

    /** Same read rules as the notifications page: personal ones by flag, broadcasts per user or session. */
    private function unreadNotifications(): int
    {
        $user = $this->request->user();

        return Notification::whereNull('seller_id')
            ->where(fn ($q) => $q->whereNull('user_id')->when($user, fn ($q) => $q->orWhere('user_id', $user->id)))
            ->get(['id', 'user_id', 'is_read', 'read_by_user_ids'])
            ->filter(fn ($n) => $n->user_id
                ? ! $n->is_read
                : ! in_array($user ? $user->id : $n->id, $user ? ($n->read_by_user_ids ?? []) : session('read_broadcast_ids', [])))
            ->count();
    }
}
