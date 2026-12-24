<?php

namespace App\Http\Controllers\AdminAuth;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminAuth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use App\Models\Admin;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Inertia\Inertia;
use Inertia\Response;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): Response
    {
        return Inertia::render('admin/auth/Login', [
            'status' => session('status'),
        ]);
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $admin = Auth::guard('admin')->user();

        // Password was correct, but 2FA is on: log back out and ask for a code.
        if ($admin && $admin->hasEnabledTwoFactorAuthentication()) {
            Auth::guard('admin')->logout();

            $request->session()->regenerate();
            $request->session()->put('admin_2fa', [
                'id'       => $admin->id,
                'remember' => $request->boolean('remember'),
                'expires'  => now()->addMinutes(10)->getTimestamp(),
            ]);

            return redirect()->route('admin.two-factor.login');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard', absolute: false));
    }

    /**
     * Show the two-factor challenge (code or recovery code).
     */
    public function twoFactorCreate(Request $request): Response|RedirectResponse
    {
        if (! $request->session()->has('admin_2fa')) {
            return redirect()->route('admin.login');
        }

        return Inertia::render('admin/auth/TwoFactorChallenge');
    }

    /**
     * Verify the two-factor code and finish logging in.
     */
    public function twoFactorStore(Request $request, TwoFactorAuthenticationProvider $provider): RedirectResponse
    {
        $pending = $request->session()->get('admin_2fa');
        // The password step only holds for a few minutes.
        $fresh = is_array($pending) && ($pending['expires'] ?? 0) >= now()->getTimestamp();
        $admin = $fresh ? Admin::find($pending['id']) : null;

        if (! $admin || ! $admin->hasEnabledTwoFactorAuthentication() || ! $admin->is_active) {
            $request->session()->forget('admin_2fa');

            return redirect()->route('admin.login');
        }

        $request->validate([
            'code'          => ['nullable', 'string', 'required_without:recovery_code'],
            'recovery_code' => ['nullable', 'string', 'required_without:code'],
        ]);

        $throttleKey = 'admin-2fa:' . $admin->id . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            throw ValidationException::withMessages([
                'code' => 'Too many attempts. Try again in ' . RateLimiter::availableIn($throttleKey) . ' seconds.',
            ]);
        }

        if ($recovery = trim((string) $request->input('recovery_code'))) {
            $valid = in_array($recovery, $admin->recoveryCodes(), true);
            if ($valid) {
                $admin->replaceRecoveryCode($recovery);
            }
            $field = 'recovery_code';
        } else {
            $code = preg_replace('/\s+/', '', (string) $request->input('code'));
            $valid = $provider->verify(decrypt($admin->two_factor_secret), $code);
            $field = 'code';
        }

        if (! $valid) {
            RateLimiter::hit($throttleKey);

            throw ValidationException::withMessages([
                $field => $field === 'code'
                    ? 'The authentication code is invalid.'
                    : 'The recovery code is invalid.',
            ]);
        }

        RateLimiter::clear($throttleKey);

        Auth::guard('admin')->login($admin, (bool) ($pending['remember'] ?? false));

        $request->session()->forget('admin_2fa');
        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard', absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('admin')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/admin/login');
    }
}
