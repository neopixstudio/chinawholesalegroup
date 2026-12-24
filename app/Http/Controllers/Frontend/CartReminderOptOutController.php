<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

/** Opened from the signed link in a reminder email, so no sign-in is needed. */
class CartReminderOptOutController extends Controller
{
    /** Only asks: mail scanners open every link, and that must not unsubscribe anyone. */
    public function show(User $user)
    {
        return view('frontend.cart-reminders', ['off' => $user->cart_reminders_off_at !== null]);
    }

    /** From the page's button, or straight from the mail app's own unsubscribe button. */
    public function update(Request $request, User $user)
    {
        $user->forceFill(['cart_reminders_off_at' => $request->boolean('resume') ? null : ($user->cart_reminders_off_at ?? now())])->save();

        return view('frontend.cart-reminders', ['off' => $user->cart_reminders_off_at !== null, 'saved' => true]);
    }
}
