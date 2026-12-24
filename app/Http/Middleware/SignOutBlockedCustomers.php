<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Staff can block a customer under Admin → Customers. Checked on every page, so it
 * covers every way of signing in and ends sessions that are already open.
 */
class SignOutBlockedCustomers
{
    public const MESSAGE = 'Your account has been blocked. Please contact us if you think this is a mistake.';

    public function handle(Request $request, Closure $next): Response
    {
        // Staff may be signed in as a customer in the same browser.
        if ($request->is('admin', 'admin/*') || ! Auth::guard('web')->user()?->blocked_at) {
            return $next($request);
        }

        // Only this guard: the session can also hold a staff or seller sign-in.
        Auth::guard('web')->logout();

        return $request->expectsJson()
            ? response()->json(['message' => self::MESSAGE], 403)
            : redirect()->route('login')->with('error', self::MESSAGE);
    }
}
