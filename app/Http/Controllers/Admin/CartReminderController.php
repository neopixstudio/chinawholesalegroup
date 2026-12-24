<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CartReminder;
use App\Models\Setting;
use App\Models\User;
use App\Support\CartReminders;
use App\Support\Sms;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CartReminderController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'users' => ['required', 'array', 'max:1000'],
            'users.*' => ['integer'],
            'channel' => ['required', Rule::in(array_keys(CartReminder::CHANNELS))],
            'message' => ['required', 'string', 'max:500'],
        ]);
        if ($data['channel'] === 'sms' && ! Sms::configured()) {
            throw ValidationException::withMessages(['channel' => 'No SMS gateway is set up. Add one in Settings → Login methods.']);
        }

        try {
            $result = CartReminders::send($data['users'], $data['channel'], $data['message'], $request->user('admin')->id);
        } catch (LockTimeoutException) {
            throw ValidationException::withMessages(['channel' => 'Other reminders are being sent right now. Try again in a minute.']);
        }

        // The wording is kept for next time.
        if ($data['message'] !== CartReminders::template()) {
            Setting::set('cart_reminder_message', $data['message']);
        }

        return response()->json($result);
    }

    /** Staff opened the WhatsApp chat for this customer. */
    public function opened(Request $request, User $user)
    {
        $data = $request->validate(['url' => ['required', 'string', 'max:5000', 'starts_with:https://wa.me/']]);
        parse_str((string) parse_url($data['url'], PHP_URL_QUERY), $query);

        // Opening the same chat again is not another reminder.
        if (! $user->cartReminders()->where('channel', 'whatsapp')->where('created_at', '>', now()->subHours(CartReminders::PAUSE_HOURS))->exists()) {
            $user->cartReminders()->create(['admin_id' => $request->user('admin')->id, 'channel' => 'whatsapp', 'status' => 'opened', 'message' => $query['text'] ?? '']);
        }

        return response()->noContent();
    }
}
