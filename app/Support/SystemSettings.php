<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

/**
 * Mail, Redis, push and maintenance settings managed from the admin panel.
 * Saved values override .env at boot; a blank value keeps the .env one.
 */
class SystemSettings
{
    public const KEYS = [
        'mail_mailer', 'mail_host', 'mail_port', 'mail_encryption', 'mail_username', 'mail_password', 'mail_from_address', 'mail_from_name',
        'redis_enabled', 'redis_host', 'redis_port', 'redis_password', 'redis_database', 'redis_for_cache', 'redis_for_sessions', 'redis_for_queue',
        'push_enabled', 'firebase_service_account', 'firebase_api_key', 'firebase_messaging_sender_id', 'firebase_app_id', 'firebase_vapid_key',
        'maintenance_enabled', 'maintenance_title', 'maintenance_message', 'maintenance_ends_at', 'maintenance_allowed_ips',
        // Customer sign-in (App\Support\LoginMethods, App\Support\Sms)
        'auth_password_enabled', 'auth_email_code_enabled', 'auth_phone_enabled', 'auth_google_enabled', 'auth_facebook_enabled',
        'google_client_id', 'google_client_secret', 'facebook_client_id', 'facebook_client_secret',
        'guest_sms_code_enabled', 'sms_driver', 'sms_api_key', 'sms_sender_id', 'sms_account_sid',
        // Product photos and search by photo (Admin\ImageSettingController)
        'image_target_kb', 'image_ai_enabled', 'voyage_api_key', 'voyage_min_similarity',
        // 1688.com product sync (Admin\Alibaba1688Controller, Services\Alibaba\Client1688)
        'alibaba_1688_app_key', 'alibaba_1688_app_secret', 'alibaba_1688_access_token',
        'alibaba_1688_price_rate', 'alibaba_1688_markup_percent',
        // Storefront chat assistant (Admin\ChatbotSettingController, App\Support\Chatbot\ChatbotSettings)
        'chatbot_enabled', 'chatbot_gemini_api_key', 'chatbot_model_primary', 'chatbot_model_secondary', 'chatbot_model_fallback',
        'chatbot_daily_limit', 'chatbot_per_ip_messages', 'chatbot_per_ip_minutes', 'chatbot_per_ip_daily',
        'chatbot_assistant_name', 'chatbot_greeting', 'chatbot_suggestions', 'chatbot_accent_color', 'chatbot_allow_images',
        'chatbot_extra_info', 'chatbot_custom_css',
        // The same assistant on the retail shop app, which reads these itself
        'chatbot_retail_enabled', 'chatbot_retail_assistant_name', 'chatbot_retail_accent_color', 'chatbot_retail_greeting',
        'chatbot_retail_suggestions', 'chatbot_retail_extra_info', 'chatbot_retail_custom_css',
    ];

    /** Stored encrypted and never sent back to the browser. */
    public const SECRETS = ['mail_password', 'redis_password', 'firebase_service_account', 'google_client_secret', 'facebook_client_secret', 'sms_api_key', 'voyage_api_key', 'alibaba_1688_app_secret', 'alibaba_1688_access_token', 'chatbot_gemini_api_key'];

    private static ?array $values = null;

    private static ?int $app = null;

    /** Saved values, secrets decrypted. Read straight from the database so a Redis cache can't hide them. */
    public static function all(): array
    {
        // Re-read per application instance (tests, Octane).
        if (self::$app !== spl_object_id(app())) {
            self::$values = null;
            self::$app = spl_object_id(app());
        }

        if (self::$values === null) {
            $stored = Setting::whereIn('key', self::KEYS)->pluck('value', 'key')->all();
            foreach (self::SECRETS as $key) {
                $stored[$key] = self::decrypt($stored[$key] ?? null);
            }
            self::$values = $stored;
        }

        return self::$values;
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        $value = self::all()[$key] ?? null;

        return filled($value) ? (string) $value : $default;
    }

    public static function enabled(string $key): bool
    {
        return self::get($key) === '1';
    }

    public static function flush(): void
    {
        self::$values = null;
    }

    public static function encrypt(string $value): string
    {
        return Crypt::encryptString($value);
    }

    private static function decrypt(?string $value): ?string
    {
        if (blank($value)) {
            return null;
        }

        try {
            return Crypt::decryptString($value);
        } catch (DecryptException) {
            return null; // saved under another APP_KEY; treat as not set
        }
    }

    /** Overrides config with the saved settings. Called once at boot. */
    public static function apply(): void
    {
        try {
            self::all();
        } catch (\Throwable) {
            return; // no database or settings table yet (fresh install, migrations)
        }

        self::applyMail();
        self::applyRedis();
        self::applyImages();
        self::apply1688();
    }

    /** 1688 open platform keys and pricing (Settings → System → 1688 product sync). */
    private static function apply1688(): void
    {
        foreach (['app_key', 'app_secret', 'access_token'] as $name) {
            if ($value = self::get("alibaba_1688_{$name}")) {
                config(["services.1688.{$name}" => $value]);
            }
        }

        foreach (['price_rate', 'markup_percent'] as $name) {
            if (filled($value = self::get("alibaba_1688_{$name}"))) {
                config(["services.1688.{$name}" => (float) $value]);
            }
        }
    }

    /** Photo compression target and AI search by photo (Settings → Images & photo search). */
    private static function applyImages(): void
    {
        if ($kb = self::get('image_target_kb')) {
            config(['images.target_kb' => (int) $kb]);
        }
        if (self::get('voyage_min_similarity') !== null) {
            config(['services.voyage.min_similarity' => (float) self::get('voyage_min_similarity')]);
        }
        // The key only takes effect while AI search is switched on.
        config(['services.voyage.key' => self::enabled('image_ai_enabled') ? self::get('voyage_api_key') : null]);
    }

    private static function applyMail(): void
    {
        $map = [
            'mail_host' => 'mail.mailers.smtp.host',
            'mail_port' => 'mail.mailers.smtp.port',
            'mail_username' => 'mail.mailers.smtp.username',
            'mail_password' => 'mail.mailers.smtp.password',
            'mail_from_address' => 'mail.from.address',
            'mail_from_name' => 'mail.from.name',
        ];
        foreach ($map as $key => $config) {
            if ($value = self::get($key)) {
                config([$config => $key === 'mail_port' ? (int) $value : $value]);
            }
        }
        if ($encryption = self::get('mail_encryption')) {
            config(['mail.mailers.smtp.scheme' => $encryption === 'ssl' ? 'smtps' : 'smtp']);
        }
        if ($mailer = self::get('mail_mailer')) {
            config(['mail.default' => $mailer]);
        }
    }

    private static function applyRedis(): void
    {
        if (! self::enabled('redis_enabled')) {
            return;
        }

        foreach (['default', 'cache'] as $connection) {
            config(["database.redis.{$connection}" => self::redisConnection($connection === 'cache' ? 1 : 0) + config("database.redis.{$connection}", [])]);
        }
        if (self::enabled('redis_for_cache')) {
            config(['cache.default' => 'redis']);
        }
        if (self::enabled('redis_for_sessions')) {
            config(['session.driver' => 'redis']);
        }
        if (self::enabled('redis_for_queue')) {
            config(['queue.default' => 'redis']);
        }
    }

    /** Connection settings from the form; $offset keeps the cache on its own database next to the main one. */
    public static function redisConnection(int $offset = 0, ?array $values = null): array
    {
        $get = fn ($key) => filled($values[$key] ?? null) ? $values[$key] : self::get($key);

        return array_filter([
            'host' => $get('redis_host'),
            'port' => $get('redis_port') ? (int) $get('redis_port') : null,
            'password' => $get('redis_password'),
            'database' => (string) ((int) ($get('redis_database') ?? 0) + $offset),
        ], fn ($value) => $value !== null);
    }

    /** Parsed service account JSON, or null when push isn't configured. */
    public static function firebaseServiceAccount(): ?array
    {
        $account = json_decode((string) self::get('firebase_service_account'), true);

        return is_array($account) && isset($account['project_id'], $account['client_email'], $account['private_key']) ? $account : null;
    }

    /** Browser-side Firebase config, or null when push is off or incomplete. */
    public static function firebaseWebConfig(): ?array
    {
        $account = self::firebaseServiceAccount();
        if (! self::enabled('push_enabled') || ! $account) {
            return null;
        }

        $config = [
            'apiKey' => self::get('firebase_api_key'),
            'authDomain' => $account['project_id'].'.firebaseapp.com',
            'projectId' => $account['project_id'],
            'messagingSenderId' => self::get('firebase_messaging_sender_id'),
            'appId' => self::get('firebase_app_id'),
        ];

        return in_array(null, $config, true) || ! self::get('firebase_vapid_key') ? null : $config;
    }
}
