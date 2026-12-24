<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Actions\GenerateNewRecoveryCodes;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;

/**
 * Two-factor authentication management for the logged-in admin.
 * Reuses Fortify's actions/provider, but against the "admin" guard.
 */
class TwoFactorController extends Controller
{
    /** Start setup: generate a secret + recovery codes (unconfirmed). */
    public function enable(Request $request, EnableTwoFactorAuthentication $enable): RedirectResponse
    {
        $request->validate(['password' => ['required', 'current_password:admin']]);

        $admin = $request->user('admin');

        if (! $admin->hasEnabledTwoFactorAuthentication()) {
            $enable($admin, true);
        }

        return back();
    }

    /** Finish setup: verify a code from the authenticator app. */
    public function confirm(Request $request, TwoFactorAuthenticationProvider $provider): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string']]);

        $admin = $request->user('admin');

        if (empty($admin->two_factor_secret)
            || ! $provider->verify(decrypt($admin->two_factor_secret), preg_replace('/\s+/', '', $request->input('code')))) {
            throw ValidationException::withMessages([
                'code' => 'The code is invalid. Check your authenticator app and try again.',
            ]);
        }

        $admin->forceFill(['two_factor_confirmed_at' => now()])->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Two-factor authentication enabled.']);

        return back()->with('admin_recovery_codes', $admin->recoveryCodes());
    }

    /** Regenerate recovery codes (old ones stop working). */
    public function regenerateRecoveryCodes(Request $request, GenerateNewRecoveryCodes $generate): RedirectResponse
    {
        $request->validate(['password' => ['required', 'current_password:admin']]);

        $admin = $request->user('admin');

        if (! $admin->hasEnabledTwoFactorAuthentication()) {
            return back();
        }

        $generate($admin);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'New recovery codes generated.']);

        return back()->with('admin_recovery_codes', $admin->fresh()->recoveryCodes());
    }

    /** Turn 2FA off (also used to cancel an unfinished setup). */
    public function disable(Request $request, DisableTwoFactorAuthentication $disable): RedirectResponse
    {
        $admin = $request->user('admin');

        // Cancelling an unconfirmed setup doesn't need a password.
        if ($admin->hasEnabledTwoFactorAuthentication()) {
            $request->validate(['password' => ['required', 'current_password:admin']]);
        }

        $disable($admin);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Two-factor authentication disabled.']);

        return back();
    }
}
