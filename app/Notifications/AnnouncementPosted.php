<?php

namespace App\Notifications;

use App\Models\Announcement;
use App\Notifications\Channels\AppPushChannel;
use App\Notifications\Channels\WebPushChannel;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/** A new announcement from the team, as a push notification (phone app and browser). Tapping it opens home, where the card is. */
class AnnouncementPosted extends Notification
{
    public function __construct(public Announcement $announcement) {}

    public function via(object $notifiable): array
    {
        return [WebPushChannel::class, AppPushChannel::class];
    }

    public function toWebPush(object $notifiable): array
    {
        $locale = $notifiable->locale ?: config('cms.default_locale');

        return [
            'title' => $this->announcement->getTranslation('title', $locale),
            'body' => Str::limit((string) $this->announcement->getTranslation('body', $locale), 180),
            'url' => route('home'),
            'app_url' => '/',
            'tag' => 'announcement-'.$this->announcement->id,
            'ttl' => 2 * 86400, // news older than two days isn't news
        ];
    }
}
