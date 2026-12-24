<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Signs out suspended sellers and rejected or suspended affiliates. */
class EnsurePanelAccount
{
    public function handle(Request $request, Closure $next, string $guard): Response
    {
        $account = Auth::guard($guard)->user();

        $blocked = match ($guard) {
            'seller' => $account && $account->is_active === false ? 'Your seller account is suspended.' : null,
            'affiliate' => $account && in_array($account->status, ['rejected', 'suspended'], true) ? 'Your affiliate account is not active.' : null,
            default => null,
        };

        if ($blocked) {
            Auth::guard($guard)->logout();
            $request->session()->regenerateToken();

            return redirect()->route("{$guard}.login")->withErrors(['email' => $blocked]);
        }

        return $next($request);
    }
}
