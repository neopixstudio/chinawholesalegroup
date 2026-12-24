<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckAdminPermission
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  ...$permissions
     */
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $admin = Auth::guard('admin')->user();

        if (!$admin) {
            abort(401);
        }

        if (!$admin->is_active) {
            Auth::guard('admin')->logout();
            abort(403, 'Your staff account has been deactivated.');
        }

        if ($admin->isAdmin()) {
            return $next($request);
        }

        if (empty($permissions)) {
            return $next($request);
        }

        if ($admin->hasAnyPermission($permissions)) {
            return $next($request);
        }

        abort(403, 'Unauthorized. You do not have permission to access this area.');
    }
}

