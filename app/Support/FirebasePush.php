<?php

namespace App\Support;

use App\Models\PushSubscription;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Sends web push notifications through Firebase Cloud Messaging (HTTP v1),
 * signed with the service account saved in System settings.
 */
class FirebasePush
{
    public static function configured(): bool
    {
        return SystemSettings::enabled('push_enabled') && SystemSettings::firebaseServiceAccount() !== null;
    }

    /** Sends to each device; devices Firebase no longer knows are forgotten. Returns how many were delivered. */
    public static function send(iterable $subscriptions, string $title, string $body, ?string $link = null): int
    {
        $account = SystemSettings::firebaseServiceAccount();
        if (! $account) {
            return 0;
        }

        $token = self::accessToken($account);
        $sent = 0;

        foreach ($subscriptions as $subscription) {
            $response = Http::withToken($token)->post("https://fcm.googleapis.com/v1/projects/{$account['project_id']}/messages:send", [
                'message' => array_filter([
                    'token' => $subscription->token,
                    'notification' => ['title' => $title, 'body' => $body],
                    'webpush' => $link ? ['fcm_options' => ['link' => $link]] : null,
                ]),
            ]);

            if ($response->successful()) {
                $sent++;
            } elseif ($response->status() === 404 || $response->json('error.status') === 'INVALID_ARGUMENT') {
                $subscription->delete();
            }
        }

        return $sent;
    }

    /** OAuth token for the service account, cached until shortly before it expires. */
    public static function accessToken(?array $account = null): string
    {
        $account ??= SystemSettings::firebaseServiceAccount() ?? throw new RuntimeException('Firebase is not configured.');

        return Cache::remember('firebase_token_' . md5($account['client_email'] . $account['private_key']), 3300, function () use ($account) {
            $now = time();
            $segments = [
                self::base64Url(json_encode(['alg' => 'RS256', 'typ' => 'JWT'])),
                self::base64Url(json_encode([
                    'iss' => $account['client_email'],
                    'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                    'aud' => 'https://oauth2.googleapis.com/token',
                    'iat' => $now,
                    'exp' => $now + 3600,
                ])),
            ];

            $key = openssl_pkey_get_private($account['private_key']);
            if (! $key || ! openssl_sign(implode('.', $segments), $signature, $key, OPENSSL_ALGO_SHA256)) {
                throw new RuntimeException('The service account private key could not be read.');
            }
            $segments[] = self::base64Url($signature);

            $response = Http::asForm()->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => implode('.', $segments),
            ]);

            return $response->json('access_token') ?? throw new RuntimeException('Google refused the service account: ' . ($response->json('error_description') ?? $response->status()));
        });
    }

    private static function base64Url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
