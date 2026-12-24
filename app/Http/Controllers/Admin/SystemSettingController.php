<?php

namespace App\Http\Controllers\Admin;

use App\Models\PushSubscription;
use App\Models\Setting;
use App\Support\FirebasePush;
use App\Support\SystemSettings;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Redis;
use Illuminate\Validation\ValidationException;

class SystemSettingController extends SettingsPageController
{
    protected function page(): array
    {
        return ['title' => 'System', 'subtitle' => 'Email, Redis, push notifications, maintenance mode and the 1688 product sync. Saved values replace the ones in .env; leave a field blank to keep .env.', 'endpoint' => '/admin/system-settings'];
    }

    protected function values(): array
    {
        return Setting::whereIn('key', SystemSettings::KEYS)->pluck('value', 'key')->all();
    }

    protected function saved(): void
    {
        SystemSettings::flush();
    }

    protected function sections(): array
    {
        return [
            'Email (SMTP)' => [
                ['mail_mailer', 'Send email with', 'select', ['nullable', 'in:smtp,sendmail,log'], 'Log writes emails to storage/logs instead of sending them', ['' => 'Server default (.env)', 'smtp' => 'SMTP server', 'sendmail' => 'Sendmail', 'log' => 'Log only (testing)']],
                ['mail_host', 'SMTP host', 'text', ['nullable', 'string', 'max:255'], 'e.g. smtp.gmail.com'],
                ['mail_port', 'Port', 'number', ['nullable', 'integer', 'min:1', 'max:65535'], '587 for TLS, 465 for SSL'],
                ['mail_encryption', 'Encryption', 'select', ['nullable', 'in:tls,ssl'], null, ['' => 'Server default (.env)', 'tls' => 'TLS / STARTTLS (587)', 'ssl' => 'SSL (465)']],
                ['mail_username', 'Username', 'text', ['nullable', 'string', 'max:255']],
                ['mail_password', 'Password', 'password', ['nullable', 'string', 'max:255'], 'Stored encrypted. Leave blank to keep the saved one.'],
                ['mail_from_address', 'From address', 'text', ['nullable', 'email', 'max:255'], 'e.g. orders@yourstore.com'],
                ['mail_from_name', 'From name', 'text', ['nullable', 'string', 'max:255']],
            ],
            'Redis' => [
                ['redis_enabled', 'Use these Redis settings', 'boolean', ['boolean'], 'Off: Redis settings from .env are used, if any'],
                ['redis_host', 'Host', 'text', ['nullable', 'string', 'max:255'], 'e.g. 127.0.0.1'],
                ['redis_port', 'Port', 'number', ['nullable', 'integer', 'min:1', 'max:65535'], 'Usually 6379'],
                ['redis_password', 'Password', 'password', ['nullable', 'string', 'max:255'], 'Stored encrypted. Leave blank to keep the saved one.'],
                ['redis_database', 'Database number', 'number', ['nullable', 'integer', 'min:0', 'max:14'], 'The cache uses the next number up'],
                ['redis_for_cache', 'Store the cache in Redis', 'boolean', ['boolean']],
                ['redis_for_sessions', 'Store sessions in Redis', 'boolean', ['boolean'], 'Switching signs everyone out once'],
                ['redis_for_queue', 'Run background jobs through Redis', 'boolean', ['boolean'], 'Needs a queue worker reading the redis connection'],
            ],
            'Push notifications' => [
                ['push_enabled', 'Send browser push notifications', 'boolean', ['boolean'], 'Customer notifications are also pushed to devices that opted in'],
                ['firebase_service_account', 'Service account JSON', 'secret', ['nullable', 'json', 'max:10000'], 'Firebase console → Project settings → Service accounts → Generate new private key. Paste the whole file. Stored encrypted.'],
                ['firebase_api_key', 'Web API key', 'text', ['nullable', 'string', 'max:255'], 'Project settings → General → Your apps (web app config)'],
                ['firebase_messaging_sender_id', 'Messaging sender ID', 'text', ['nullable', 'string', 'max:255']],
                ['firebase_app_id', 'App ID', 'text', ['nullable', 'string', 'max:255']],
                ['firebase_vapid_key', 'Web push certificate (VAPID key)', 'text', ['nullable', 'string', 'max:255'], 'Project settings → Cloud Messaging → Web Push certificates'],
            ],
            '1688 product sync' => [
                ['alibaba_1688_app_key', 'App key', 'text', ['nullable', 'string', 'max:255'], 'open.1688.com → Console → your app. Needed by Products → Sync 1688.'],
                ['alibaba_1688_app_secret', 'App secret', 'password', ['nullable', 'string', 'max:255'], 'Stored encrypted. Leave blank to keep the saved one.'],
                ['alibaba_1688_access_token', 'Access token', 'password', ['nullable', 'string', 'max:1000'], 'The buyer token from the 1688 console. It expires after about 10 hours, so paste a fresh one when it stops working. Stored encrypted.'],
                ['alibaba_1688_price_rate', 'Price rate (1688 CNY → your currency)', 'number', ['nullable', 'numeric', 'min:0.0001', 'max:1000'], 'Each 1688 price is multiplied by this rate. Leave empty or 1 to keep the 1688 price.'],
                ['alibaba_1688_markup_percent', 'Markup percent', 'number', ['nullable', 'numeric', 'min:0', 'max:1000'], 'Added after the rate. 20 means the selling price is 20% higher.'],
            ],
            'Maintenance' => [
                ['maintenance_enabled', 'Store is in maintenance mode', 'boolean', ['boolean'], 'Shoppers and sellers see the maintenance page. The admin panel and signed-in staff are not affected.'],
                ['maintenance_title', 'Title', 'text', ['nullable', 'string', 'max:255'], 'We will be back soon'],
                ['maintenance_ends_at', 'Expected back at', 'datetime', ['nullable', 'date'], 'Shown on the page; leave empty if unknown'],
                ['maintenance_message', 'Message', 'textarea', ['nullable', 'string', 'max:2000'], 'The store is down for scheduled maintenance. Please check back shortly.'],
                ['maintenance_allowed_ips', 'Allowed IP addresses', 'textarea', ['nullable', 'string', 'max:2000'], 'One per line. These visitors see the store as normal. Your IP: ' . request()->ip()],
            ],
        ];
    }

    protected function actions(): array
    {
        return [
            'Email (SMTP)' => [['test-mail', 'Send test email']],
            'Redis' => [['test-redis', 'Test connection']],
            'Push notifications' => [['test-push', 'Check credentials']],
        ];
    }

    /** Refuses settings that would break the site the moment they are applied. */
    protected function check(array $validated): void
    {
        if (filled($validated['firebase_service_account'] ?? null)) {
            $account = json_decode($validated['firebase_service_account'], true);
            if (! isset($account['project_id'], $account['client_email'], $account['private_key'])) {
                throw ValidationException::withMessages(['firebase_service_account' => 'This is not a Firebase service account file (project_id, client_email and private_key are missing).']);
            }
        }

        // Turning Redis on with settings that can't connect would take the site down.
        if (($validated['redis_enabled'] ?? false) && (! SystemSettings::enabled('redis_enabled') || $this->redisChanged($validated))) {
            $error = $this->pingRedis(SystemSettings::redisConnection(values: $validated));
            if ($error) {
                throw ValidationException::withMessages(['redis_host' => "Could not connect to Redis, so it was not switched on: {$error}"]);
            }
        }
    }

    private function redisChanged(array $validated): bool
    {
        foreach (['redis_host', 'redis_port', 'redis_password', 'redis_database'] as $key) {
            if (filled($validated[$key] ?? null) && (string) $validated[$key] !== (string) SystemSettings::get($key)) {
                return true;
            }
        }

        return false;
    }

    private function pingRedis(array $connection): ?string
    {
        $name = 'settings_check';
        config(["database.redis.{$name}" => $connection + config('database.redis.default', [])]);

        try {
            Redis::connection($name)->ping();

            return null;
        } catch (\Throwable $e) {
            return $e->getMessage();
        } finally {
            Redis::purge($name);
        }
    }

    protected function actionTestMail(): string
    {
        $to = Auth::guard('admin')->user()->email;
        Mail::raw('This is a test email from ' . config('app.name') . '. Your email settings work.', fn ($message) => $message->to($to)->subject('Test email'));

        return config('mail.default') === 'log'
            ? "Written to the log (the mailer is set to Log only), addressed to {$to}."
            : "Test email sent to {$to}.";
    }

    protected function actionTestRedis(): string
    {
        $error = $this->pingRedis(SystemSettings::redisConnection());
        if ($error) {
            throw new \RuntimeException("Could not connect: {$error}");
        }

        return 'Connected to Redis.';
    }

    protected function actionTestPush(): string
    {
        if (! SystemSettings::firebaseServiceAccount()) {
            throw new \RuntimeException('Paste the service account JSON and save first.');
        }
        FirebasePush::accessToken();
        $devices = PushSubscription::count();

        return 'Firebase accepted the service account. ' . ($devices ? "{$devices} device(s) are signed up for push." : 'No devices have signed up yet.')
            . (SystemSettings::firebaseWebConfig() ? '' : ' Fill in the web app fields too, or shoppers cannot sign up.');
    }
}
