<?php

namespace App\Jobs;

use App\Mail\CartReminderMail;
use App\Models\CartReminder;
use App\Support\CartReminders;
use App\Support\Sms;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class SendCartReminder implements ShouldQueue
{
    use Queueable;

    /** Never retried: a gateway can time out after it has already sent the message. */
    public int $tries = 1;

    public bool $deleteWhenMissingModels = true;

    /** The links are made during the request, where the site's address is certain. */
    public function __construct(public CartReminder $reminder, public string $link, public string $unsubscribe) {}

    public function handle(): void
    {
        if ($this->reminder->status !== 'queued') {
            return;
        }

        $user = $this->reminder->user;
        if ($user->cart_reminders_off_at) {
            $this->reminder->update(['status' => 'skipped', 'error' => 'Unsubscribed first']);

            return;
        }

        if ($user->blocked_at) {
            $this->reminder->update(['status' => 'skipped', 'error' => 'Customer was blocked first']);

            return;
        }

        $items = $user->cartItems()->with('product:id,title')->get()->whereNotNull('product');
        if ($items->isEmpty()) {
            $this->reminder->update(['status' => 'skipped', 'error' => 'The cart was emptied or ordered first']);

            return;
        }

        try {
            if ($this->reminder->channel === 'sms') {
                Sms::send((string) Sms::normalize($user->phone), $this->reminder->message);
                $test = Sms::driver() === 'log';
            } else {
                Mail::to($user->email)->send(new CartReminderMail($this->reminder->message, $items->map(fn ($item) => ['title' => $item->product->title, 'quantity' => $item->quantity])->values()->all(), $this->link, $this->unsubscribe));
                $test = CartReminders::mailIsTest();
            }
        } catch (\Throwable $e) {
            $this->failed($e);

            return;
        }

        $this->reminder->update(['status' => $test ? 'test' : 'sent']);
    }

    /** Also called by the queue when the job is killed, e.g. on a timeout. */
    public function failed(?\Throwable $e): void
    {
        if ($e) {
            report($e);
        }
        $this->reminder->update(['status' => 'failed', 'error' => Str::limit($e?->getMessage() ?: 'Unknown error', 200)]);
    }
}
