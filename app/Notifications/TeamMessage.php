<?php

namespace App\Notifications;

use App\Notifications\Channels\AppPushChannel;
use App\Notifications\Channels\WebPushChannel;
use Illuminate\Notifications\Notification;

/** A message an admin sends to one learner or a group: home screen + phone. */
class TeamMessage extends Notification
{
    public function __construct(public string $title, public string $body, public ?string $url = null) {}

    public function via(object $notifiable): array
    {
        return ['database', WebPushChannel::class, AppPushChannel::class];
    }

    public function toArray(object $notifiable): array
    {
        return ['kind' => 'message', 'title' => $this->title, 'body' => $this->body, 'url' => $this->url];
    }

    public function toWebPush(object $notifiable): array
    {
        return ['title' => $this->title, 'body' => $this->body, 'url' => $this->url ?: route('home'), 'tag' => 'message'];
    }
}
