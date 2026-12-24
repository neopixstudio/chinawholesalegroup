<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Inertia\Inertia;
use Inertia\Middleware;
use Inertia\Support\Header;
use App\Models\Category;
use App\Models\Setting;
use App\Models\Partner;
use App\Services\CartService;
use App\Services\WishlistService;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Inertia visits that land on a Blade (storefront) page are turned into
     * a full page load, so links from the admin panel keep working.
     */
    public function handle(Request $request, Closure $next)
    {
        $response = parent::handle($request, $next);

        if (
            $request->header(Header::INERTIA)
            && $request->isMethod('GET')
            && ! $response->headers->has(Header::INERTIA)
            && $response->isSuccessful()
            && str_contains((string) $response->headers->get('Content-Type'), 'text/html')
        ) {
            return Inertia::location($request->fullUrl());
        }

        return $response;
    }

    /**
     * Define the props that are shared by default.
     *
     * Props are wrapped in closures so they are only resolved for Inertia
     * responses, not for the Blade storefront.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => fn () => Setting::get('site_name', config('app.name')),
            'auth' => [
                'user' => $request->user(),
                'admin' => fn () => $request->user('admin') ? [
                    'id' => $request->user('admin')->id,
                    'name' => $request->user('admin')->name,
                    'email' => $request->user('admin')->email,
                    'role' => $request->user('admin')->role ?? 'admin',
                    'permissions' => $request->user('admin')->permissions ?? [],
                    'is_active' => (bool) ($request->user('admin')->is_active ?? true),
                ] : null,
                'seller' => fn () => ($seller = $request->user('seller')) ? [
                    'id' => $seller->id,
                    'name' => $seller->name,
                    'email' => $seller->email,
                    'store_name' => $seller->store_name,
                    'verified' => $seller->isVerified(),
                ] : null,
                'affiliate' => fn () => ($affiliate = $request->user('affiliate')) ? [
                    'id' => $affiliate->id,
                    'name' => $affiliate->name,
                    'email' => $affiliate->email,
                    'code' => $affiliate->code,
                    'status' => $affiliate->status,
                ] : null,
            ],
            // Messages from the last redirect, shown by the seller and affiliate panels.
            'flash' => fn () => array_filter(['success' => $request->session()->get('success'), 'error' => $request->session()->get('error')]),
            'sidebarOpen' => !$request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            'globalCategories'     => fn () => Category::with('subCategories')->get(),
            // Only what the pages display: the settings table also holds mail/Redis config,
            // company records and encrypted credentials, and this reaches guests on /admin/login.
            'siteSettings'         => fn () => Arr::only(Setting::allAsArray(), ['site_name', 'site_logo', 'site_favicon']),
            'cartCount'            => fn () => app(CartService::class)->count(),
            'wishlistCount'        => fn () => app(WishlistService::class)->count(),
            'wishlistedProductIds' => fn () => app(WishlistService::class)->ids(),
            'globalPartners'       => fn () => Partner::where('is_active', true)->orderBy('order')->get(),
            'admin' => fn () => $request->user('admin') ? [
                'notificationsCount' => \App\Models\Order::where('status', 'pending')->count()
                    + \App\Models\ContactMessage::where('is_read', false)->count()
                    + \App\Models\Product::where('stock', '<=', 5)->count(),
                'unreadContactsCount' => \App\Models\ContactMessage::where('is_read', false)->count()
            ] : null
        ];
    }
}
