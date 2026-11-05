<?php

namespace App\Notifications\Channels;

use App\Models\PushSubscription;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

/**
 * Sends a notification to every phone the learner allowed notifications on.
 * The notification provides toWebPush(): ['title', 'body', 'url', 'tag'].
 * Phones that unsubscribed (or uninstalled) are forgotten.
 */
class WebPushChannel
{
    public static function configured(): bool
    {
        return filled(config('cms.push.public_key')) && filled(config('cms.push.private_key'));
    }

    public function send(object $notifiable, Notification $notification): void
    {
        $subscriptions = $notifiable->routeNotificationFor('webPush', $notification);

        if (! self::configured() || $subscriptions === null || $subscriptions->isEmpty()) {
            return;
        }

        $payload = json_encode($notification->toWebPush($notifiable), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $push = new WebPush(['VAPID' => [
            'subject' => config('cms.push.subject'),
            'publicKey' => config('cms.push.public_key'),
            'privateKey' => config('cms.push.private_key'),
        ]], ['TTL' => 6 * 3600, 'urgency' => 'normal']);

        foreach ($subscriptions as $subscription) {
            $push->queueNotification(Subscription::create([
                'endpoint' => $subscription->endpoint,
                'publicKey' => $subscription->public_key,
                'authToken' => $subscription->auth_token,
                'contentEncoding' => $subscription->content_encoding,
            ]), $payload);
        }

        foreach ($push->flush() as $report) {
            if ($report->isSubscriptionExpired()) {
                PushSubscription::where('endpoint_hash', PushSubscription::hashOf($report->getEndpoint()))->delete();
            } elseif (! $report->isSuccess()) {
                Log::warning('Push notification failed', ['reason' => $report->getReason()]);
            }
        }
    }
}
