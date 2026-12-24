<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Session\Middleware\AuthenticateSession as BaseAuthenticateSession;

/**
 * Ends a session once its account's password changes elsewhere (a password reset,
 * an admin setting a staff member's password).
 *
 * Laravel's version keeps one password hash per guard. When a different account
 * signs in on the same session without it being flushed first, that stale hash
 * would sign the new account straight out; here it is replaced instead.
 */
class AuthenticateSession extends BaseAuthenticateSession
{
    public function handle($request, Closure $next)
    {
        if ($request->hasSession() && ($user = $request->user())) {
            $driver = $this->auth->getDefaultDriver();
            $ownerKey = 'password_hash_owner_'.$driver;
            $owner = get_class($user).':'.$user->getAuthIdentifier();

            if ($request->session()->get($ownerKey) !== $owner) {
                $request->session()->forget('password_hash_'.$driver);
                $request->session()->put($ownerKey, $owner);
            }
        }

        return parent::handle($request, $next);
    }
}
