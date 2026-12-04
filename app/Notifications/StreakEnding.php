<?php

namespace App\Notifications;

use App\Notifications\Channels\AppPushChannel;
use App\Notifications\Channels\WebPushChannel;
use Illuminate\Notifications\Notification;

/** In the evening, to a learner who learned yesterday but not yet today: their streak ends at midnight. */
class StreakEnding extends Notification
{
    public function __construct(public int $streak) {}

    public function via(object $notifiable): array
    {
        return [WebPushChannel::class, AppPushChannel::class];
    }

    public function toWebPush(object $notifiable): array
    {
        $locale = $notifiable->locale;

        return [
            'title' => __('Your :count-day streak ends tonight', ['count' => $this->streak], $locale),
            'body' => __('Read one short lesson or answer a quiz before midnight to keep it.', [], $locale),
            'url' => route('journey'),
            'tag' => 'streak-ending',
            'channel' => 'reminders',
        ];
    }
}
