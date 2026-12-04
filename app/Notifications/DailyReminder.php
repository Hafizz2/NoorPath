<?php

namespace App\Notifications;

use App\Notifications\Channels\AppPushChannel;
use App\Notifications\Channels\WebPushChannel;
use Illuminate\Notifications\Notification;

/**
 * The once-a-day nudge (browser and phone app push), worded for where the learner is:
 * a streak to keep, or a lesson waiting for them.
 */
class DailyReminder extends Notification
{
    public function __construct(public int $streak, public ?string $nextLesson = null, public ?string $url = null) {}

    public function via(object $notifiable): array
    {
        return [WebPushChannel::class, AppPushChannel::class];
    }

    public function toWebPush(object $notifiable): array
    {
        $locale = $notifiable->locale;

        [$title, $body] = $this->streak > 0
            ? [
                __('Keep your :count-day streak!', ['count' => $this->streak], $locale),
                __('One short lesson or daily task today keeps it going.', [], $locale),
            ]
            : [
                __('Your journey is waiting', [], $locale),
                $this->nextLesson
                    ? __('Next: :lesson — just a few minutes.', ['lesson' => $this->nextLesson], $locale)
                    : __('A few minutes today brings you one step closer.', [], $locale),
            ];

        return ['title' => $title, 'body' => $body, 'url' => $this->url ?: route('journey'), 'tag' => 'daily-reminder', 'channel' => 'reminders'];
    }
}
