<?php

namespace App\Support;

/**
 * Which customer sign-in options the login page offers (Admin → Settings → Login methods).
 * A method is only offered when it is switched on AND fully set up.
 */
class LoginMethods
{
    /** Switch => default when never saved. */
    public const SWITCHES = [
        'auth_password_enabled' => '1',
        'auth_email_code_enabled' => '1',
        'auth_phone_enabled' => '0',
        'auth_google_enabled' => '0',
        'auth_facebook_enabled' => '0',
        'guest_sms_code_enabled' => '0',
    ];

    /** Social providers (Socialite driver => label). */
    public const SOCIAL = ['google' => 'Google', 'facebook' => 'Facebook'];

    private static function on(string $key): bool
    {
        return (SystemSettings::get($key) ?? self::SWITCHES[$key]) === '1';
    }

    public static function password(): bool
    {
        return self::on('auth_password_enabled');
    }

    public static function emailCode(): bool
    {
        return self::on('auth_email_code_enabled');
    }

    public static function phone(): bool
    {
        return self::on('auth_phone_enabled') && Sms::configured();
    }

    /**
     * Must someone ordering without an account prove their phone number with an SMS code?
     * Stays required while SMS is not working: anyone could order under any number otherwise.
     */
    public static function guestCode(): bool
    {
        return self::on('guest_sms_code_enabled');
    }

    public static function google(): bool
    {
        return self::social('google');
    }

    public static function facebook(): bool
    {
        return self::social('facebook');
    }

    /** A social provider is on and has its app credentials saved. */
    public static function social(string $provider): bool
    {
        return isset(self::SOCIAL[$provider])
            && self::on("auth_{$provider}_enabled")
            && filled(SystemSettings::get("{$provider}_client_id"))
            && filled(SystemSettings::get("{$provider}_client_secret"));
    }

    /** Point Socialite at the saved credentials for this provider. */
    public static function configureSocial(string $provider): void
    {
        config(["services.{$provider}" => [
            'client_id' => SystemSettings::get("{$provider}_client_id"),
            'client_secret' => SystemSettings::get("{$provider}_client_secret"),
            'redirect' => route('auth.social.callback', $provider),
        ]]);
    }

    /** For the login view. */
    public static function forView(): array
    {
        return [
            'password' => self::password(),
            'emailCode' => self::emailCode(),
            'phone' => self::phone(),
            'google' => self::google(),
            'facebook' => self::facebook(),
        ];
    }
}
