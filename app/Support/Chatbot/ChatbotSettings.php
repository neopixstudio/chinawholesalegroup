<?php

namespace App\Support\Chatbot;

use App\Support\SystemSettings;

/**
 * The chat assistant's settings from Admin → Settings → Chat assistant, each with a safe fallback
 * (a blank or invalid value uses the default from config/chatbot.php).
 */
class ChatbotSettings
{
    /** provider (config/ai.php) => the setting holding its model */
    private const MODEL_SETTINGS = ['gemini' => 'model_primary', 'gemini_second' => 'model_secondary', 'gemini_last' => 'model_fallback'];

    public static function get(string $name): string
    {
        return trim((string) SystemSettings::get('chatbot_'.$name));
    }

    public static function apiKey(): ?string
    {
        return self::get('gemini_api_key') ?: null;
    }

    /** @return array<string, string> provider => model, tried in this order */
    public static function models(): array
    {
        $models = [];
        foreach (self::MODEL_SETTINGS as $provider => $name) {
            $models[$provider] = self::get($name) ?: (string) config('chatbot.models.'.$provider);
        }

        return $models;
    }

    /** @return array{messages: int, minutes: int, daily: int} */
    public static function perIp(): array
    {
        return [
            'messages' => self::positiveInt('per_ip_messages', 'per_ip.messages'),
            'minutes' => self::positiveInt('per_ip_minutes', 'per_ip.minutes'),
            'daily' => self::positiveInt('per_ip_daily', 'per_ip.daily'),
        ];
    }

    /** Messages a day for the whole site */
    public static function dailyLimit(): int
    {
        return self::positiveInt('daily_limit', 'daily_limit');
    }

    public static function assistantName(): string
    {
        return self::get('assistant_name') ?: (string) config('chatbot.assistant_name');
    }

    public static function greeting(): string
    {
        return self::get('greeting') ?: (string) config('chatbot.greeting');
    }

    /** @return list<string> at most four suggested questions */
    public static function suggestions(): array
    {
        $lines = self::get('suggestions');
        $list = $lines !== '' ? (preg_split('/\R/', $lines) ?: []) : (array) config('chatbot.suggestions');

        return array_slice(array_values(array_filter(array_map(fn ($line) => mb_substr(trim((string) $line), 0, 120), $list))), 0, 4);
    }

    /** What the shop wants the assistant to know besides what is on the site */
    public static function extraInfo(): string
    {
        return self::get('extra_info');
    }

    /** The admin's CSS for the chat window, safe inside a <style> element (no "<", so it cannot close the element) */
    public static function customCss(): string
    {
        return trim(str_replace('<', '', self::get('custom_css')));
    }

    /** Visitors may attach an image (on unless switched off) */
    public static function imagesAllowed(): bool
    {
        return self::get('allow_images') !== '0';
    }

    /** A #rgb / #rrggbb colour, or null for the shop's own green */
    public static function accentColor(): ?string
    {
        $color = self::get('accent_color');

        return preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', $color) ? $color : null;
    }

    /** #fff or #111, whichever reads better on the chat colour (null without a colour) */
    public static function accentTextColor(): ?string
    {
        $color = self::accentColor();
        if ($color === null) {
            return null;
        }

        $hex = ltrim($color, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }
        [$r, $g, $b] = array_map(function (string $pair): float {
            $v = hexdec($pair) / 255;

            return $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
        }, str_split($hex, 2));
        $luminance = 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;

        // Contrast with white is 1.05/(L+0.05); with #111 it is (L+0.05)/(0.0056+0.05). Pick the larger.
        return 1.05 / ($luminance + 0.05) >= ($luminance + 0.05) / 0.0556 ? '#fff' : '#111';
    }

    /** Puts the admin's key into every Gemini provider the assistant uses (call before prompting) */
    public static function applyAiConfig(): void
    {
        foreach (array_keys(self::MODEL_SETTINGS) as $provider) {
            config(["ai.providers.$provider.key" => self::apiKey()]);
        }
    }

    private static function positiveInt(string $name, string $default): int
    {
        $value = (int) self::get($name);

        return $value > 0 ? $value : (int) config('chatbot.'.$default);
    }
}
