<?php

namespace App\Http\Controllers\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Shared last steps for the passwordless sign-in methods (email code, SMS code, Google).
 */
class CustomerLogin
{
    /** A brand-new account: they agreed to the terms via the notice on the login page. */
    public static function registered(User $user): void
    {
        $user->forceFill(['terms_accepted_at' => now()])->save();
        event(new Registered($user));
    }

    /**
     * The visitor just proved they own this email address, but the account was
     * made by someone who never did (password sign-up without verification).
     * Drop whatever that person set, so they cannot keep a way in.
     */
    public static function claimUnverifiedEmail(User $user): void
    {
        if ($user->email_verified_at) {
            return;
        }

        $user->forceFill([
            'password' => null,
            'remember_token' => null,
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'email_verified_at' => now(),
        ])->save();

        // Sign out any session the original registrant still has.
        if (config('session.driver') === 'database') {
            \Illuminate\Support\Facades\DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }
    }

    public static function complete(Request $request, User $user): RedirectResponse
    {
        // Two-factor is on: the code or Google only stands in for the password, so ask
        // for the authenticator code too (Fortify's challenge reads these keys).
        if ($user->hasEnabledTwoFactorAuthentication()) {
            $request->session()->put(['login.id' => $user->getKey(), 'login.remember' => true]);

            return redirect()->route('two-factor.login');
        }

        // The guest cart and wishlist are merged by the Login listener (AppServiceProvider).
        Auth::login($user, remember: true);

        $request->session()->regenerate();

        return redirect()->intended(route('home', absolute: false));
    }
}
