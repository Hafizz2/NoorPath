<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DeviceToken;
use App\Models\Popup;
use App\Models\PushSubscription;
use App\Support\LearnerState;
use Illuminate\Http\Request;

/**
 * Phone notifications: register this phone, the daily reminder settings,
 * and the notices (gifts, messages from the team) shown on the home screen.
 */
class NotificationController extends Controller
{
    public function subscribe(Request $request)
    {
        $data = $request->validate([
            'endpoint' => ['required', 'url:https', 'max:2000'],
            'keys.p256dh' => ['required', 'string', 'max:255'],
            'keys.auth' => ['required', 'string', 'max:255'],
            'content_encoding' => ['nullable', 'in:aesgcm,aes128gcm'],
        ]);

        // One row per phone; if someone else used this phone before, it's theirs now.
        PushSubscription::updateOrCreate(
            ['endpoint_hash' => PushSubscription::hashOf($data['endpoint'])],
            [
                'user_id' => $request->user()->id,
                'endpoint' => $data['endpoint'],
                'public_key' => $data['keys']['p256dh'],
                'auth_token' => $data['keys']['auth'],
                'content_encoding' => $data['content_encoding'] ?? 'aes128gcm',
            ],
        );

        return response()->json(['subscribed' => true]);
    }

    /** The phone app's push address (an Expo push token). One row per phone, moved to whoever signed in last. */
    public function registerDevice(Request $request)
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:255', 'regex:/^(ExponentPushToken|ExpoPushToken)\[[^\]]+\]$/'],
            'platform' => ['nullable', 'in:android,ios'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        DeviceToken::updateOrCreate(
            ['token' => $data['token']],
            ['user_id' => $request->user()->id, 'platform' => $data['platform'] ?? 'android', 'device_name' => $data['device_name'] ?? null, 'last_seen_at' => now()],
        );

        return response()->json(['registered' => true]);
    }

    public function forgetDevice(Request $request)
    {
        $data = $request->validate(['token' => ['required', 'string', 'max:255']]);
        DeviceToken::where('user_id', $request->user()->id)->where('token', $data['token'])->delete();

        return response()->json(['registered' => false]);
    }

    public function unsubscribe(Request $request)
    {
        $data = $request->validate(['endpoint' => ['required', 'string', 'max:2000']]);

        $request->user()->pushSubscriptions()->where('endpoint_hash', PushSubscription::hashOf($data['endpoint']))->delete();

        return response()->json(['subscribed' => false]);
    }

    public function reminders(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'enabled' => (bool) $user->reminders_enabled,
            'hour' => (int) $user->reminder_hour,
            'public_key' => config('cms.push.public_key'),
        ]);
    }

    public function updateReminders(Request $request)
    {
        $data = $request->validate([
            'enabled' => ['required', 'boolean'],
            'hour' => ['required', 'integer', 'between:5,23'],
        ]);

        // Not mass-assignable on purpose: set field by field.
        $request->user()->forceFill(['reminders_enabled' => $data['enabled'], 'reminder_hour' => $data['hour']])->save();

        return $this->reminders($request);
    }

    public function notices(Request $request)
    {
        return response()->json([
            'data' => $request->user()->unreadNotifications()->latest()->limit(10)->get()
                ->map(fn ($n) => ['id' => $n->id, ...$n->data, 'created_at' => $n->created_at])
                ->values(),
        ]);
    }

    /** The inbox: gifts and messages from the team, read or not, with the unread count. */
    public function inbox(Request $request)
    {
        $notices = LearnerState::notices($request->user());

        return response()->json(['data' => $notices, 'unread' => collect($notices)->where('read', false)->count()]);
    }

    public function readAllNotices(Request $request)
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return response()->noContent();
    }

    /** Pop-ups this learner hasn't tapped OK on yet. */
    public function popups(Request $request)
    {
        return response()->json(['data' => Popup::pendingFor($request->user())]);
    }

    public function acknowledgePopup(Request $request, Popup $popup)
    {
        $data = $request->validate(['platform' => ['nullable', 'in:web,app']]);
        $popup->acknowledge($request->user(), $data['platform'] ?? 'web');

        return response()->noContent();
    }

    public function readNotice(Request $request, string $id)
    {
        $request->user()->unreadNotifications()->whereKey($id)->update(['read_at' => now()]);

        return response()->noContent();
    }
}
