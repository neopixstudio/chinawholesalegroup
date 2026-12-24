<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\PushSubscription;
use App\Support\SystemSettings;
use Illuminate\Http\Request;

class PushSubscriptionController extends Controller
{
    /** Remembers a browser's Firebase token, against the shopper when signed in. */
    public function store(Request $request)
    {
        abort_unless(SystemSettings::firebaseWebConfig(), 404);

        $validated = $request->validate(['token' => ['required', 'string', 'max:512']]);

        PushSubscription::updateOrCreate(['token' => $validated['token']], ['user_id' => $request->user()?->id]);

        return response()->json(['subscribed' => true]);
    }

    /** Firebase's background worker, which must be served from the site root. */
    public function worker()
    {
        $config = SystemSettings::firebaseWebConfig();
        abort_unless($config, 404);

        $script = <<<'JS'
        importScripts('https://www.gstatic.com/firebasejs/10.12.2/firebase-app-compat.js');
        importScripts('https://www.gstatic.com/firebasejs/10.12.2/firebase-messaging-compat.js');
        firebase.initializeApp(__CONFIG__);
        firebase.messaging();
        JS;

        return response(str_replace('__CONFIG__', json_encode($config), $script), 200, [
            'Content-Type' => 'application/javascript',
            'Cache-Control' => 'no-cache',
            'Service-Worker-Allowed' => '/',
        ]);
    }
}
