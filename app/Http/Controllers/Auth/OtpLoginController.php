<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\LoginCodeMail;
use App\Models\User;
use App\Support\LoginMethods;
use App\Support\OneTimeCode;
use App\Support\Seo;
use App\Support\Sms;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * One-time-code sign-in by email or by phone (SMS). The account is created on
 * the first successful verification.
 */
class OtpLoginController extends Controller
{
    /**
     * Send a one-time login code.
     */
    public function send(Request $request)
    {
        [$channel, $field, $identifier] = $this->identify($request);
        $key = $channel . ':' . $identifier;

        OneTimeCode::send($key, $field, $request->ip(), 20, fn (string $otp) => $channel === 'phone'
            ? Sms::send($identifier, "{$otp} is your " . Seo::siteName() . ' login code. It expires in ' . OneTimeCode::TTL_MINUTES . ' minutes. Do not share it with anyone.')
            : Mail::to($identifier)->send(new LoginCodeMail($otp, OneTimeCode::TTL_MINUTES)));

        return response()->json(['message' => 'OTP sent successfully.']);
    }

    /**
     * Verify the code and sign the customer in (creating the account on first login).
     */
    public function verify(Request $request)
    {
        $request->validate(['otp' => ['required', 'string', 'min:4', 'max:6']]);
        [$channel, , $identifier] = $this->identify($request);

        $ipKey = 'otp-verify-ip:' . $request->ip();

        if (RateLimiter::tooManyAttempts($ipKey, 20)) {
            throw ValidationException::withMessages(['otp' => ['Too many attempts. Please wait ' . RateLimiter::availableIn($ipKey) . ' seconds.']]);
        }
        RateLimiter::hit($ipKey, 600);

        if ($problem = OneTimeCode::problem($channel . ':' . $identifier, $request->otp)) {
            throw ValidationException::withMessages(['otp' => [$problem]]);
        }

        $user = $channel === 'phone' ? $this->phoneUser($identifier) : $this->emailUser($identifier);

        return CustomerLogin::complete($request, $user);
    }

    /**
     * Which channel the request uses and its normalised identifier.
     *
     * @return array{0: string, 1: string, 2: string} [channel, form field, identifier]
     */
    private function identify(Request $request): array
    {
        if ($request->input('channel') === 'phone') {
            abort_unless(LoginMethods::phone(), 404);
            $request->validate(['phone' => ['required', 'string', 'max:30']]);
            $phone = Sms::normalize($request->input('phone'));
            if (! $phone) {
                throw ValidationException::withMessages(['phone' => ['Enter a valid Bangladeshi mobile number, e.g. 01712345678.']]);
            }

            return ['phone', 'phone', $phone];
        }

        abort_unless(LoginMethods::emailCode(), 404);
        $request->validate(['email' => ['required', 'string', 'email', 'max:255']]);

        return ['email', 'email', Str::lower(trim($request->input('email')))];
    }

    private function emailUser(string $email): User
    {
        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();

        if (! $user) {
            $user = User::create(['email' => $email, 'name' => Str::before($email, '@')]);
            CustomerLogin::registered($user);
        }

        CustomerLogin::claimUnverifiedEmail($user); // the code proved they own the address

        return $user;
    }

    private function phoneUser(string $phone): User
    {
        if ($user = User::where('login_phone', $phone)->first()) {
            return $user;
        }

        // Only a number proven by an earlier SMS code (login_phone) identifies an account. The
        // profile/checkout phone is never verified, so matching on it would let someone save a
        // victim's number on their own account and receive the victim's SMS sign-in.
        $local = '0' . substr($phone, 3);
        // Someone who has only ordered as a guest (or through staff) now gets that record as their
        // account. It never had a way to sign in, so nobody else can have set it up.
        $user = User::withoutAccount()->wherePhone($local)->oldest('id')->first()
            ?? User::create(['name' => 'Customer ' . substr($phone, -4), 'phone' => $local]);
        $user->forceFill(['login_phone' => $phone, 'phone_verified_at' => now()])->save();
        CustomerLogin::registered($user);

        return $user;
    }
}
