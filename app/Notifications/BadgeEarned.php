<?php

namespace App\Notifications;

use App\Models\Badge;
use App\Notifications\Channels\AppPushChannel;
use App\Notifications\Channels\WebPushChannel;
use Illuminate\Notifications\Notification;

/** "You earned a badge": in the inbox, and on the phone. */
class BadgeEarned extends Notification
{
    public function __construct(public Badge $badge) {}

    public function via(object $notifiable): array
    {
        return ['database', WebPushChannel::class, AppPushChannel::class];
    }

    private function title(object $notifiable): string
    {
        return __('New badge: :name', ['name' => $this->badge->getTranslation('name', $notifiable->locale ?: config('cms.default_locale'))], $notifiable->locale);
    }

    private function body(object $notifiable): string
    {
        return $this->badge->getTranslation('description', $notifiable->locale ?: config('cms.default_locale'), false)
            ?: __('MashaAllah! Keep going — see all your badges on your profile.', [], $notifiable->locale);
    }

    public function toArray(object $notifiable): array
    {
        return ['kind' => 'badge', 'title' => $this->title($notifiable), 'body' => $this->body($notifiable), 'icon' => $this->badge->icon, 'badge_id' => $this->badge->id];
    }

    public function toWebPush(object $notifiable): array
    {
        return ['title' => $this->title($notifiable), 'body' => $this->body($notifiable), 'url' => route('notifications'), 'tag' => 'badge'];
    }
}
