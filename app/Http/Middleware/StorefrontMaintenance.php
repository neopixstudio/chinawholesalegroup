<?php

namespace App\Http\Middleware;

use App\Support\SystemSettings;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Maintenance mode switched from System settings. The admin panel stays open,
 * and signed-in staff and allowed IPs see the site as normal.
 */
class StorefrontMaintenance
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! SystemSettings::enabled('maintenance_enabled') || $this->bypasses($request)) {
            return $next($request);
        }

        $endsAt = SystemSettings::get('maintenance_ends_at');
        $endsAt = $endsAt ? Carbon::parse($endsAt) : null;
        $headers = $endsAt && $endsAt->isFuture() ? ['Retry-After' => (string) max(60, now()->diffInSeconds($endsAt, true))] : ['Retry-After' => '3600'];

        if ($request->expectsJson()) {
            return response()->json(['message' => SystemSettings::get('maintenance_title', 'We will be back soon')], 503, $headers);
        }

        return response()->view('frontend.errors.maintenance', [
            'title' => SystemSettings::get('maintenance_title', 'We will be back soon'),
            'message' => SystemSettings::get('maintenance_message', 'The store is down for scheduled maintenance. Please check back shortly.'),
            'endsAt' => $endsAt?->isFuture() ? $endsAt : null,
        ], 503, $headers);
    }

    private function bypasses(Request $request): bool
    {
        if ($request->is('admin', 'admin/*', 'up') || Auth::guard('admin')->check()) {
            return true;
        }

        $allowed = preg_split('/[\s,]+/', (string) SystemSettings::get('maintenance_allowed_ips'), -1, PREG_SPLIT_NO_EMPTY);

        return in_array($request->ip(), $allowed, true);
    }
}
