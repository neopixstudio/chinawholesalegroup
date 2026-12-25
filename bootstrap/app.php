<?php

use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state', 'cc_cookie']);

        $middleware->validateCsrfTokens(except: ['cart-reminders/unsubscribe/*']);

        $middleware->web(append: [
            \App\Http\Middleware\SignOutBlockedCustomers::class,
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
            \App\Http\Middleware\StorefrontMaintenance::class,
            \App\Http\Middleware\TrackAffiliateReferral::class,
        ]);

        // Global (runs before routing) so it also catches unknown URLs and old slugs.
        $middleware->append(\App\Http\Middleware\SeoRedirects::class);
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);

        // Switched off, the chat assistant answers 404 without using up anyone's rate limit.
        $middleware->prependToPriorityList(
            before: \Illuminate\Routing\Middleware\ThrottleRequests::class,
            prepend: \App\Http\Middleware\EnsureChatbotEnabled::class,
        );

        $middleware->alias([
            'admin.can' => \App\Http\Middleware\CheckAdminPermission::class,
            'admin.area' => \App\Http\Middleware\CheckAdminArea::class,
            'auth.session' => \App\Http\Middleware\AuthenticateSession::class,
            'panel.active' => \App\Http\Middleware\EnsurePanelAccount::class,
        ]);

        // Each panel has its own sign-in page.
        $middleware->redirectGuestsTo(fn (Request $request) => match (true) {
            $request->is('seller', 'seller/*') => route('seller.login'),
            $request->is('affiliate', 'affiliate/*') => route('affiliate.login'),
            default => route('login'),
        });
        $middleware->redirectUsersTo(fn (Request $request) => match (true) {
            $request->is('seller/*') => route('seller.dashboard'),
            $request->is('affiliate/*') => route('affiliate.dashboard'),
            default => route('dashboard'),
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
