<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\PushSubscription;
use Illuminate\Http\Request;

/** Stores and removes browser push subscriptions; signed-in students get personal reminders, guests get general news. */
class PushController extends Controller
{
    public function subscribe(Request $request)
    {
        $data = $request->validate([
            'endpoint' => ['required', 'string', 'max:2000', 'url:https'],
            'keys.p256dh' => 'required|string|max:255',
            'keys.auth' => 'required|string|max:255',
            'contentEncoding' => 'nullable|in:aes128gcm,aesgcm',
        ]);

        PushSubscription::updateOrCreate(
            ['endpoint_hash' => PushSubscription::hashFor($data['endpoint'])],
            [
                'endpoint' => $data['endpoint'],
                'user_id' => $request->user()?->id,
                'public_key' => $data['keys']['p256dh'],
                'auth_token' => $data['keys']['auth'],
                'content_encoding' => $data['contentEncoding'] ?? 'aes128gcm',
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 250),
            ]
        );

        return response()->json(['ok' => true, 'message' => __('Notifications are on for this browser.')]);
    }

    public function unsubscribe(Request $request)
    {
        $data = $request->validate(['endpoint' => 'required|string|max:2000']);
        PushSubscription::where('endpoint_hash', PushSubscription::hashFor($data['endpoint']))->delete();

        return response()->json(['ok' => true, 'message' => __('Notifications are off for this browser.')]);
    }

    public function offline()
    {
        return view('site.offline');
    }
}
