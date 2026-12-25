<?php

namespace App\Providers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Observers\PaymentObserver;
use App\Models\SellerWithdrawal;
use App\Observers\OrderItemObserver;
use App\Observers\OrderObserver;
use App\Observers\SellerWithdrawalObserver;
use App\Support\SystemSettings;
use App\View\Composers\StorefrontComposer;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(\App\Mcp\ModelRegistry::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        // Analytics: storefront customer login / sign-up (not admin or seller logins).
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Auth\Events\Registered::class, function ($e) {
            if ($e->user instanceof \App\Models\User) {
                \App\Support\Tracking::flash('sign_up', ['method' => 'email']);
            }
        });
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Auth\Events\Login::class, function ($e) {
            if ($e->guard === 'web' && $e->user instanceof \App\Models\User) {
                \App\Support\Tracking::flash('login', ['method' => request()->routeIs('login.verify-otp') ? 'otp' : 'password']);

                // Keep what the guest added before signing in, whichever way they signed in.
                app(\App\Services\CartService::class)->mergeSessionIntoDb($e->user);
                app(\App\Services\WishlistService::class)->mergeSessionIntoDb($e->user);
            }
        });

        // Orders take stock at once, so nobody may place them by the hundred. Many phones share
        // one address on mobile networks, hence the generous limit.
        \Illuminate\Support\Facades\RateLimiter::for('checkout', fn ($request) => \Illuminate\Cache\RateLimiting\Limit::perMinutes(10, 30)->by($request->user()?->id ?: $request->ip()));

        // Chat assistant: messages per visitor IP in a short window and per day, so no single visitor can use up
        // the site's daily cap (Settings → Chat assistant).
        \Illuminate\Support\Facades\RateLimiter::for('chatbot', function ($request) {
            $limit = \App\Support\Chatbot\ChatbotSettings::perIp();

            return [
                \Illuminate\Cache\RateLimiting\Limit::perMinutes($limit['minutes'], $limit['messages'])->by('window:'.$request->ip()),
                \Illuminate\Cache\RateLimiting\Limit::perDay($limit['daily'])->by('day:'.$request->ip()),
            ];
        });

        // Mail and Redis from System settings override .env.
        SystemSettings::apply();

        View::composer(['layouts.frontend', 'frontend.*'], StorefrontComposer::class);

        // Stock and accounting follow orders and payouts automatically.
        Order::observe(OrderObserver::class);
        OrderItem::observe(OrderItemObserver::class);
        SellerWithdrawal::observe(SellerWithdrawalObserver::class);
        \App\Models\AffiliatePayout::observe(\App\Observers\AffiliatePayoutObserver::class);
        Payment::observe(PaymentObserver::class);
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
