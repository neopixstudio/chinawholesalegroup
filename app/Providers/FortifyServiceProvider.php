<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Models\User;
use App\Support\LoginMethods;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureActions();
        $this->configureViews();
        $this->configureRateLimiting();
    }

    /**
     * Configure Fortify actions.
     */
    private function configureActions(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::createUsersUsing(CreateNewUser::class);

        // Email + password sign-in, unless switched off in Admin → Settings → Login methods.
        // Accounts made with Google or a phone code have no password and never match here.
        Fortify::authenticateUsing(function (Request $request) {
            if (! LoginMethods::password()) {
                throw ValidationException::withMessages([Fortify::username() => 'Password sign-in is turned off. Please use another option.']);
            }

            $user = User::whereRaw('LOWER(email) = ?', [Str::lower(trim((string) $request->input(Fortify::username())))])->first();

            return $user && $user->password && Hash::check((string) $request->input('password'), $user->password) ? $user : null;
        });
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn (Request $request) => view('frontend.auth.login', [
            'status' => $request->session()->get('status'),
            'methods' => LoginMethods::forView(),
        ]));

        Fortify::resetPasswordView(fn (Request $request) => view('frontend.auth.reset-password', [
            'email' => $request->email,
            'token' => $request->route('token'),
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]));

        Fortify::requestPasswordResetLinkView(fn (Request $request) => view('frontend.auth.forgot-password', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::verifyEmailView(fn (Request $request) => view('frontend.auth.verify-email', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::registerView(fn () => LoginMethods::password() ? view('frontend.auth.register', [
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]) : redirect()->route('login'));

        Fortify::twoFactorChallengeView(fn () => view('frontend.auth.two-factor-challenge'));

        Fortify::confirmPasswordView(fn () => view('frontend.auth.confirm-password'));
    }

    /**
     * Configure rate limiting.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())).'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });

    }
}
