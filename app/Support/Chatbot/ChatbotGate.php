<?php

namespace App\Support\Chatbot;

use App\Models\ChatbotMessage;
use App\Support\SystemSettings;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;

/** The chat assistant's switch and the site-wide daily message cap (Admin → Settings → Chat assistant). */
class ChatbotGate
{
    /** Held while the daily count is checked and changed */
    private const LOCK = 'chatbot:count-lock';

    /** Switched on, and a Gemini key saved: without one every answer would fail */
    public static function enabled(): bool
    {
        return SystemSettings::enabled('chatbot_enabled') && ChatbotSettings::apiKey() !== null;
    }

    /** The retail shop app's own switch; it uses the same key */
    public static function retailEnabled(): bool
    {
        return SystemSettings::enabled('chatbot_retail_enabled') && ChatbotSettings::apiKey() !== null;
    }

    /** Messages the retail shop app answered today. It keeps its own count, so this one comes from the saved messages. */
    public static function retailTodayCount(): int
    {
        return ChatbotMessage::where('shop', 'retail')->where('created_at', '>=', now(config('app.shop_timezone'))->startOfDay()->utc())
            ->whereNotIn('status', [ChatbotMessage::FAILED, ChatbotMessage::DAILY_LIMIT])->count();
    }

    public static function todayCount(): int
    {
        return (int) Cache::get(self::key(), 0);
    }

    /** Counts one message; false (and nothing counted) once today's cap is reached, or when the count stays locked. */
    public static function take(): bool
    {
        return (bool) self::locked(function (): bool {
            if (self::todayCount() >= ChatbotSettings::dailyLimit()) {
                return false;
            }

            Cache::add(self::key(), 0, now()->addDays(2));
            Cache::increment(self::key());

            return true;
        });
    }

    /** Returns a counted message that got no answer at all. */
    public static function giveBack(): void
    {
        self::locked(function (): void {
            if (self::todayCount() > 0) {
                Cache::decrement(self::key());
            }
        });
    }

    /** Runs $change while holding the count lock (waiting up to a second); null when the lock stays taken. */
    private static function locked(\Closure $change): mixed
    {
        try {
            return Cache::lock(self::LOCK, 5)->block(1, $change);
        } catch (LockTimeoutException) {
            return null;
        }
    }

    private static function key(): string
    {
        return 'chatbot:count:'.now(config('app.shop_timezone'))->toDateString();
    }
}
