<?php

namespace App\Notifications;

use App\Notifications\Channels\AppPushChannel;
use App\Notifications\Channels\WebPushChannel;
use Illuminate\Notifications\Notification;

/** "You received a gift": shown on the learner's home screen and sent to their phone. */
class GiftReceived extends Notification
{
    public function __construct(public int $gems, public int $points, public string $message = '') {}

    public function via(object $notifiable): array
    {
        return ['database', WebPushChannel::class, AppPushChannel::class];
    }

    private function title(object $notifiable): string
    {
        return __('You received a gift of :gems gems!', ['gems' => $this->gems], $notifiable->locale);
    }

    private function body(object $notifiable): string
    {
        return $this->message !== '' ? $this->message : __('A gift from the Rihla team. Keep going!', [], $notifiable->locale);
    }

    public function toArray(object $notifiable): array
    {
        return ['kind' => 'gift', 'title' => $this->title($notifiable), 'body' => $this->body($notifiable), 'gems' => $this->gems, 'points' => $this->points];
    }

    public function toWebPush(object $notifiable): array
    {
        return ['title' => $this->title($notifiable), 'body' => $this->body($notifiable), 'url' => route('home'), 'tag' => 'gift'];
    }
}
