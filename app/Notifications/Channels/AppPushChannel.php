<?php

namespace App\Notifications\Channels;

use App\Models\DeviceToken;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Push notifications to the phone app, through Expo's push service (which
 * delivers through Firebase Cloud Messaging on Android). Works with the
 * notification's toWebPush() payload: ['title', 'body', 'url', 'tag'] — the
 * web URL is turned into the app's own screen (or 'app_url' says which), and
 * 'channel' picks the Android channel: 'messages' (heads-up, the default) or
 * 'reminders'. 'ttl' (seconds, default 7 days): a phone that stays offline
 * longer doesn't get it at all, rather than days late.
 *
 * Phones that uninstalled the app (DeviceNotRegistered) are forgotten.
 * EXPO_ACCESS_TOKEN is only needed if "enhanced push security" is switched
 * on for the project at expo.dev.
 */
class AppPushChannel
{
    public const ENDPOINT = 'https://exp.host/--/api/v2/push/send';

    public function send(object $notifiable, Notification $notification): void
    {
        $tokens = DeviceToken::where('user_id', $notifiable->getKey())->pluck('token');
        if ($tokens->isEmpty() || ! method_exists($notification, 'toWebPush')) {
            return;
        }

        $payload = $notification->toWebPush($notifiable);
        $messages = $tokens->map(fn (string $token) => [
            'to' => $token,
            'title' => $payload['title'] ?? 'Rihla',
            'body' => $payload['body'] ?? '',
            'data' => ['url' => $payload['app_url'] ?? self::appPath($payload['url'] ?? null), 'tag' => $payload['tag'] ?? null],
            'sound' => 'default',
            'priority' => 'high',
            'ttl' => (int) ($payload['ttl'] ?? 7 * 86400),
            'channelId' => $payload['channel'] ?? 'messages',
        ])->values()->all();

        try {
            $response = Http::timeout(8)
                ->withHeaders(array_filter(['Authorization' => config('services.expo.access_token') ? 'Bearer '.config('services.expo.access_token') : null]))
                ->acceptJson()
                ->post(self::ENDPOINT, $messages);
        } catch (Throwable $e) {
            Log::warning('App push failed', ['error' => $e->getMessage()]);

            return;
        }

        foreach ((array) $response->json('data', []) as $i => $ticket) {
            if (($ticket['status'] ?? null) !== 'error') {
                continue;
            }
            if (($ticket['details']['error'] ?? null) === 'DeviceNotRegistered' && isset($messages[$i])) {
                DeviceToken::where('token', $messages[$i]['to'])->delete();
            } else {
                Log::warning('App push refused', ['message' => $ticket['message'] ?? null]);
            }
        }
    }

    /** "https://site/app/lessons/12" → "/lesson/12", the app's screen for it. */
    public static function appPath(?string $url): string
    {
        $path = '/'.ltrim((string) parse_url((string) $url, PHP_URL_PATH), '/');
        $path = preg_replace('#^.*?/app(?=/|$)#', '', $path) ?: '/';

        return match (true) {
            (bool) preg_match('#^/lessons/(\d+)#', $path, $m) => '/lesson/'.$m[1],
            (bool) preg_match('#^/paths/(\d+)#', $path, $m) => '/path/'.$m[1],
            (bool) preg_match('#^/community/(\d+)#', $path, $m) => '/post/'.$m[1],
            str_starts_with($path, '/checklist') => '/daily',
            str_starts_with($path, '/journey') => '/journey',
            str_starts_with($path, '/community') => '/community',
            str_starts_with($path, '/notifications') => '/inbox',
            default => '/inbox',
        };
    }
}
