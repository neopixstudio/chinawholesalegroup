<?php

namespace App\Http\Controllers\Admin;

use App\Models\Setting;
use App\Support\LoginMethods;
use App\Support\Seo;
use App\Support\Sms;
use App\Support\SystemSettings;
use Illuminate\Validation\ValidationException;

/**
 * Admin → Settings → Login methods: which ways customers can sign in,
 * plus the Google, Facebook and SMS gateway credentials those need.
 */
class LoginSettingController extends SettingsPageController
{
    private const KEYS = [
        'auth_password_enabled', 'auth_email_code_enabled', 'auth_phone_enabled', 'auth_google_enabled', 'auth_facebook_enabled',
        'google_client_id', 'google_client_secret', 'facebook_client_id', 'facebook_client_secret',
        'guest_sms_code_enabled', 'sms_driver', 'sms_api_key', 'sms_sender_id', 'sms_account_sid',
    ];

    protected function page(): array
    {
        return [
            'title' => 'Login methods',
            'subtitle' => 'Choose how customers sign in. Each option shows on the login page once it is switched on and set up.',
            'endpoint' => '/admin/login-settings',
        ];
    }

    protected function values(): array
    {
        return array_merge(LoginMethods::SWITCHES, array_filter(
            Setting::whereIn('key', [...self::KEYS, 'sms_test_number'])->pluck('value', 'key')->all(),
            fn ($v) => $v !== null && $v !== '',
        ), [
            'google_redirect_info' => route('auth.social.callback', 'google'),
            'facebook_redirect_info' => route('auth.social.callback', 'facebook'),
        ]);
    }

    protected function saved(): void
    {
        SystemSettings::flush();
    }

    protected function sections(): array
    {
        return [
            'Sign-in options' => [
                ['auth_password_enabled', 'Email + password', 'boolean', ['boolean'], 'Customers sign in with their email and a password, and can create an account with one.'],
                ['auth_email_code_enabled', 'Email login code', 'boolean', ['boolean'], 'A 6-digit code is emailed; no password needed. Needs working email (Settings → System → Email).'],
                ['auth_phone_enabled', 'Phone number + SMS code', 'boolean', ['boolean'], 'A 6-digit code is sent by SMS to a Bangladeshi mobile number. Set up the SMS gateway below first.'],
                ['auth_google_enabled', 'Sign in with Google (Gmail)', 'boolean', ['boolean'], 'Needs the Google Client ID and secret below.'],
                ['auth_facebook_enabled', 'Sign in with Facebook', 'boolean', ['boolean'], 'Needs the Facebook App ID and secret below.'],
            ],
            'Guest checkout' => [
                ['guest_sms_code_enabled', 'Confirm guest phone numbers by SMS', 'boolean', ['boolean'], 'Anyone ordering without signing in must enter a code sent to their mobile number, on the main site and the retail site. Each code costs one SMS. Send a test SMS below before switching this on.'],
            ],
            'Google' => [
                ['google_client_id', 'Client ID', 'text', ['nullable', 'string', 'max:255'], 'Google Cloud console → APIs & Services → Credentials → Create OAuth client ID (Web application).'],
                ['google_client_secret', 'Client secret', 'password', ['nullable', 'string', 'max:255'], 'Stored encrypted. Leave blank to keep the saved one.'],
                ['google_redirect_info', 'Authorised redirect URI (copy into Google)', 'text', ['nullable'], 'Paste exactly this into "Authorised redirect URIs": '.route('auth.social.callback', 'google')],
            ],
            'Facebook' => [
                ['facebook_client_id', 'App ID', 'text', ['nullable', 'string', 'max:255'], 'developers.facebook.com → My Apps → Create app (Consumer) → add "Facebook Login". App settings → Basic shows the App ID and secret.'],
                ['facebook_client_secret', 'App secret', 'password', ['nullable', 'string', 'max:255'], 'Stored encrypted. Leave blank to keep the saved one.'],
                ['facebook_redirect_info', 'Valid OAuth redirect URI (copy into Facebook)', 'text', ['nullable'], 'Facebook Login → Settings → paste exactly this into "Valid OAuth Redirect URIs": '.route('auth.social.callback', 'facebook').'. Switch the app to Live mode so customers can use it.'],
            ],
            'SMS gateway' => [
                ['sms_driver', 'Send SMS with', 'select', ['nullable', 'in:'.implode(',', array_keys(Sms::DRIVERS))], null, ['' => 'Not set up'] + Sms::DRIVERS],
                ['sms_api_key', 'API key / token', 'password', ['nullable', 'string', 'max:500'], 'BulkSMSBD: API key. SSL Wireless: API token. Twilio: Auth token. Stored encrypted.'],
                ['sms_sender_id', 'Sender ID', 'text', ['nullable', 'string', 'max:50'], 'BulkSMSBD: sender ID. SSL Wireless: SID. Twilio: a Messaging Service SID (MG…, recommended), your Twilio number in +E.164 form (e.g. +15005550006), or an approved alphanumeric sender ID.'],
                ['sms_account_sid', 'Twilio Account SID', 'text', ['nullable', 'string', 'max:100'], 'Twilio only. Starts with AC; find it on the Twilio Console home page next to the Auth token.'],
                ['sms_test_number', 'Test number', 'text', ['nullable', 'string', 'max:30'], 'Save, then press "Send test SMS" to send a message to this number.'],
            ],
        ];
    }

    protected function actions(): array
    {
        return ['SMS gateway' => [['test-sms', 'Send test SMS']]];
    }

    protected function check(array $validated): void
    {
        if (($validated['auth_phone_enabled'] ?? false) && blank($validated['sms_driver'] ?? null)) {
            throw ValidationException::withMessages(['sms_driver' => 'Choose an SMS gateway before switching on phone login.']);
        }
        // Without a working gateway nobody could order as a guest.
        if (($validated['guest_sms_code_enabled'] ?? false) && (blank($validated['sms_driver'] ?? null) || ($validated['sms_driver'] !== 'log'
            && (blank($validated['sms_sender_id'] ?? null) || (blank($validated['sms_api_key'] ?? null) && blank(SystemSettings::get('sms_api_key'))))))) {
            throw ValidationException::withMessages(['sms_driver' => 'Set up the SMS gateway, with its API key and sender ID, before asking guests for a code.']);
        }
        if (($validated['auth_google_enabled'] ?? false)
            && (blank($validated['google_client_id'] ?? null) || (blank($validated['google_client_secret'] ?? null) && blank(SystemSettings::get('google_client_secret'))))) {
            throw ValidationException::withMessages(['google_client_id' => 'Enter the Google Client ID and secret before switching on Google sign-in.']);
        }
        if (($validated['auth_facebook_enabled'] ?? false)
            && (blank($validated['facebook_client_id'] ?? null) || (blank($validated['facebook_client_secret'] ?? null) && blank(SystemSettings::get('facebook_client_secret'))))) {
            throw ValidationException::withMessages(['facebook_client_id' => 'Enter the Facebook App ID and secret before switching on Facebook sign-in.']);
        }
        if (($validated['sms_driver'] ?? null) === 'twilio') {
            $this->checkTwilio($validated);
        }
        if (filled($validated['sms_test_number'] ?? null) && ! Sms::normalize($validated['sms_test_number'])) {
            throw ValidationException::withMessages(['sms_test_number' => 'Enter a Bangladeshi mobile number, e.g. 01712345678.']);
        }
    }

    private function checkTwilio(array $validated): void
    {
        $errors = [];
        if (! Sms::validTwilioAccountSid($validated['sms_account_sid'] ?? null)) {
            $errors['sms_account_sid'] = 'Enter your Twilio Account SID: "AC" followed by 32 letters and digits.';
        }
        if (! Sms::validTwilioSender($validated['sms_sender_id'] ?? null)) {
            $errors['sms_sender_id'] = 'Enter a Messaging Service SID (MG…), a Twilio number like +15005550006, or an alphanumeric sender ID of up to 11 characters.';
        }
        if (blank($validated['sms_api_key'] ?? null) && blank(SystemSettings::get('sms_api_key'))) {
            $errors['sms_api_key'] = 'Enter your Twilio Auth token.';
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }

    protected function actionTestSms(): string
    {
        $number = Sms::normalize(Setting::get('sms_test_number'));
        if (! $number) {
            throw new \RuntimeException('Enter a test number and save first.');
        }
        if (! Sms::configured()) {
            throw new \RuntimeException('The SMS gateway is not fully set up yet. Fill in the fields and save.');
        }

        Sms::send($number, 'Test message from '.Seo::siteName().'. SMS sign-in is working.');

        return 'Test SMS sent to '.Sms::display($number).(Sms::driver() === 'log' ? ' (written to the log; "Log only" sends nothing).' : '.');
    }
}
