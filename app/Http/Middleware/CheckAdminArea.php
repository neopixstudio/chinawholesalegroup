<?php

namespace App\Http\Middleware;

use App\Admin\AdminAreas;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enforces staff permissions for every admin page, by URL (see AdminAreas).
 * Hiding a module from the sidebar is not enough: this is what keeps staff
 * out of the modules they were not given.
 */
class CheckAdminArea
{
    public function handle(Request $request, Closure $next): Response
    {
        $admin = Auth::guard('admin')->user();

        if (! $admin) {
            return $next($request); // auth:admin deals with guests
        }

        if (! $admin->is_active) {
            Auth::guard('admin')->logout();
            $request->session()->invalidate();

            abort(403, 'Your staff account has been deactivated.');
        }

        if (AdminAreas::allows($admin, $request->path())) {
            return $next($request);
        }

        // Staff without the dashboard land on the first module they can use.
        if (AdminAreas::normalize($request->path()) === 'dashboard' && $request->isMethod('GET') && ($home = AdminAreas::home($admin))) {
            return redirect($home);
        }

        abort(403, 'Unauthorized. You do not have permission to access this area.');
    }
}
