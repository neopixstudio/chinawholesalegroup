<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\LoginMethods;
use Illuminate\Http\Request;
use Laravel\Socialite\Contracts\User as SocialUser;
use Laravel\Socialite\Facades\Socialite;

/**
 * "Continue with Google / Facebook". Matches an existing account by the provider's
 * ID, then by the provider-verified email; otherwise creates one.
 */
class SocialLoginController extends Controller
{
    public function redirect(string $provider)
    {
        abort_unless(LoginMethods::social($provider), 404);
        LoginMethods::configureSocial($provider);

        $driver = Socialite::driver($provider);

        return ($provider === 'facebook' ? $driver->scopes(['email']) : $driver)->redirect();
    }

    public function callback(Request $request, string $provider)
    {
        abort_unless(LoginMethods::social($provider), 404);
        LoginMethods::configureSocial($provider);

        $name = LoginMethods::SOCIAL[$provider];

        if ($request->has('error')) { // they pressed Cancel on the provider's screen
            return redirect()->route('login');
        }

        try {
            $social = Socialite::driver($provider)->user();
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('login')->withErrors(['social' => "{$name} sign-in did not complete. Please try again."]);
        }

        $column = $provider.'_id';
        $email = $social->getEmail() ? strtolower($social->getEmail()) : null;
        $verified = $email && $this->emailVerified($provider, $social);

        $user = User::where($column, $social->getId())->first();

        if (! $user && $verified) {
            $user = User::whereRaw('LOWER(email) = ?', [$email])->first();
            if ($user) {
                CustomerLogin::claimUnverifiedEmail($user); // the provider vouches for the address
            }
        }

        if (! $user) {
            if (! $verified) {
                return redirect()->route('login')->withErrors(['social' => "Your {$name} account has no verified email address. Please use another sign-in option."]);
            }

            $user = User::create(['name' => $social->getName() ?: strtok($email, '@'), 'email' => $email]);
            CustomerLogin::registered($user);
        }

        $user->forceFill(array_filter([
            $column => $social->getId(),
            'email_verified_at' => $user->email_verified_at ?? ($verified && $user->email === $email ? now() : null),
        ]))->save();

        return CustomerLogin::complete($request, $user);
    }

    private function emailVerified(string $provider, SocialUser $social): bool
    {
        // Facebook only returns an email address once its owner has confirmed it.
        if ($provider === 'facebook') {
            return true;
        }

        return (bool) ($social->user['email_verified'] ?? $social->user['verified_email'] ?? false);
    }
}
