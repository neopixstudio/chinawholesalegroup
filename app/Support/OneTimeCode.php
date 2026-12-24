<?php

namespace App\Support;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Six-digit codes sent by email or SMS: for signing in, and for proving a phone number at guest checkout.
 * The key names what the code is for, so a code sent for one purpose never works for another.
 */
class OneTimeCode
{
    public const TTL_MINUTES = 10;

    private const MAX_ATTEMPTS = 5;

    /**
     * Sends a new code, or answers with a JSON error under $field.
     *
     * @param  \Closure(string): void  $deliver
     */
    public static function send(string $key, string $field, string $ipKey, int $perIpHourly, \Closure $deliver): void
    {
        // One code per minute per address/number, 6 per hour per address/number, and a cap per IP.
        $limits = ['otp-send-min:' . $key => [1, 60], 'otp-send-hour:' . $key => [6, 3600], 'otp-send-ip:' . $ipKey => [$perIpHourly, 3600]];
        foreach ($limits as $limiterKey => [$max]) {
            if (RateLimiter::tooManyAttempts($limiterKey, $max)) {
                $seconds = RateLimiter::availableIn($limiterKey);
                self::refuse($field, "Please wait {$seconds} seconds before requesting another code.", 429);
            }
        }

        $code = (string) random_int(100000, 999999);

        try {
            $deliver($code);
        } catch (\Throwable $e) {
            report($e);
            self::refuse($field, 'We could not send the code right now. Please try again in a few minutes.', 503);
        }

        foreach ($limits as $limiterKey => [, $decay]) {
            RateLimiter::hit($limiterKey, $decay);
        }

        Cache::put('otp_' . $key, ['hash' => hash('sha256', $code), 'attempts' => 0], now()->addMinutes(self::TTL_MINUTES));

        if (app()->isLocal()) {
            Log::info("OTP for {$key}: {$code}");
        }
    }

    /** Why the code is not accepted, or null when it is right. A right code works once. */
    public static function problem(string $key, string $code): ?string
    {
        $cacheKey = 'otp_' . $key;
        $entry = Cache::get($cacheKey);

        if (is_array($entry) && hash_equals($entry['hash'], hash('sha256', trim($code)))) {
            Cache::forget($cacheKey);

            return null;
        }

        if (is_array($entry) && ++$entry['attempts'] >= self::MAX_ATTEMPTS) {
            Cache::forget($cacheKey); // brute-force guard: code is burned, request a new one

            return 'Too many wrong codes. Please request a new one.';
        }
        if (is_array($entry)) {
            Cache::put($cacheKey, $entry, now()->addMinutes(self::TTL_MINUTES));
        }

        return 'The code is incorrect or has expired.';
    }

    private static function refuse(string $field, string $message, int $status): never
    {
        throw new HttpResponseException(response()->json(['errors' => [$field => [$message]]], $status));
    }
}
