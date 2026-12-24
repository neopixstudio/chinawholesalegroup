<?php

namespace App\Support;

use App\Jobs\SendCartReminder;
use App\Models\CartReminder;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/** Reminds customers of what they left in their cart, by SMS, email or WhatsApp. */
class CartReminders
{
    /** A customer gets at most one reminder in this time, whichever channel it went by. */
    public const PAUSE_HOURS = 24;

    /** A cart touched more recently than this is not abandoned: the customer may still be shopping. */
    public const ACTIVE_MINUTES = 60;

    public const DEFAULT_MESSAGE = 'Hi {name}, you left {items} in your cart at {store}. Complete your order here: {link}';

    /** What the admin dialog needs: the saved message, and which channels can be used. */
    public static function options(): array
    {
        return [
            'message' => self::template(),
            'channels' => [
                ['key' => 'sms', 'label' => 'SMS', 'needs' => 'phone', 'available' => Sms::configured(), 'note' => match (true) {
                    ! Sms::configured() => 'No SMS gateway is set up. Add one in Settings → Login methods.',
                    Sms::driver() === 'log' => 'SMS is in test mode: messages are written to the log, not sent.',
                    default => null,
                }],
                ['key' => 'email', 'label' => 'Email', 'needs' => 'email', 'available' => true, 'note' => self::mailIsTest() ? 'Email is in test mode: messages are written to the log, not sent.' : null],
                ['key' => 'whatsapp', 'label' => 'WhatsApp', 'needs' => 'phone', 'available' => true, 'note' => 'Opens each chat with the message filled in. You press send in WhatsApp.'],
            ],
        ];
    }

    public static function template(): string
    {
        return Setting::get('cart_reminder_message') ?: self::DEFAULT_MESSAGE;
    }

    /**
     * Queues SMS or email, or prepares WhatsApp links.
     *
     * @param  list<int>  $userIds
     * @return array{queued: int, links: list<array{id: int, name: string, url: string}>, skipped: list<array{name: string, reason: string}>}
     */
    public static function send(array $userIds, string $channel, string $template, ?int $adminId): array
    {
        // Two staff members, or a double click, must not message the same customer twice.
        return Cache::lock('cart-reminders', 60)->block(10, function () use ($userIds, $channel, $template, $adminId) {
            $result = ['queued' => 0, 'links' => [], 'skipped' => []];

            $users = User::whereIn('id', $userIds)->withMax('cartItems', 'updated_at')
                ->with('cartItems.product:id,title')
                ->withCount(['cartReminders as recent_reminders' => fn ($q) => $q->delivered()->where('created_at', '>', now()->subHours(self::PAUSE_HOURS))])
                ->get();

            foreach ($users as $user) {
                if ($reason = self::reasonToSkip($user, $channel)) {
                    $result['skipped'][] = ['name' => $user->name, 'reason' => $reason];

                    continue;
                }

                $message = self::message($user, $template);
                if ($channel === 'whatsapp') {
                    $result['links'][] = ['id' => $user->id, 'name' => $user->name, 'url' => 'https://wa.me/' . Sms::normalize($user->phone) . '?text=' . rawurlencode($message)];

                    continue;
                }

                $reminder = CartReminder::create(['user_id' => $user->id, 'admin_id' => $adminId, 'channel' => $channel, 'status' => 'queued', 'message' => $message]);
                SendCartReminder::dispatch($reminder, self::link(), self::unsubscribeLink($user));
                $result['queued']++;
            }

            return $result;
        });
    }

    /** Asks customers to sign in first: the cart would look empty to someone signed out. */
    public static function link(): string
    {
        return route('checkout.sign-in');
    }

    /** Signed without the domain, so it stays valid when a proxy changes http to https. */
    public static function unsubscribeLink(User $user): string
    {
        return url(URL::signedRoute('cart-reminders.unsubscribe', $user, absolute: false));
    }

    public static function mailIsTest(): bool
    {
        return in_array(config('mail.default'), ['log', 'array'], true);
    }

    private static function reasonToSkip(User $user, string $channel): ?string
    {
        return match (true) {
            $user->blocked_at !== null => 'Blocked customer',
            // Turned off by email, but meant for any channel.
            $user->cart_reminders_off_at !== null => 'Unsubscribed from reminders',
            // Products in Trash do not load, so a cart holding only those has nothing to offer.
            $user->cartItems->whereNotNull('product')->isEmpty() => 'Nothing left in the cart',
            $channel === 'email' && blank($user->email) => 'No email address',
            $channel !== 'email' && ! Sms::normalize($user->phone) => 'No valid mobile number',
            now()->subMinutes(self::ACTIVE_MINUTES)->lt($user->cart_items_max_updated_at) => 'Used the cart in the last hour',
            $user->recent_reminders > 0 => 'Already reminded in the last ' . self::PAUSE_HOURS . ' hours',
            default => null,
        };
    }

    private static function message(User $user, string $template): string
    {
        $titles = $user->cartItems->pluck('product.title')->filter()->unique()->values();
        $more = $titles->count() - 1;

        return strtr($template, [
            '{name}' => $user->name,
            '{items}' => Str::limit($titles->first(), 40) . ($more > 0 ? " and {$more} more" : ''),
            '{store}' => Seo::siteName(),
            '{link}' => self::link(),
        ]);
    }
}
