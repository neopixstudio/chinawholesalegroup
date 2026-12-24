<?php

namespace App\Http\Controllers\Panel;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/** Email and password sign-in shared by the seller and affiliate panels. */
trait PanelAuth
{
    abstract protected function guardName(): string;

    protected function attemptLogin(Request $request, string $failed): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        // Five wrong passwords per account and address, then a pause (the route also caps requests per IP).
        $key = $this->guardName() . '-login:' . Str::lower($credentials['email']) . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->onlyInput('email')->withErrors([
                'email' => 'Too many sign-in attempts. Please try again in ' . RateLimiter::availableIn($key) . ' seconds.',
            ]);
        }

        if (Auth::guard($this->guardName())->attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::clear($key);
            $request->session()->regenerate();

            return redirect()->intended(route($this->guardName() . '.dashboard'));
        }

        RateLimiter::hit($key, 300);

        return back()->onlyInput('email')->withErrors(['email' => $failed]);
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard($this->guardName())->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route($this->guardName() . '.login');
    }
}
