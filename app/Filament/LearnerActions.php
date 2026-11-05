<?php

namespace App\Filament;

use App\Models\User;
use App\Notifications\GiftReceived;
use App\Notifications\TeamMessage;
use App\Services\GamificationService;
use Filament\Forms;
use Filament\Notifications\Notification;
use Illuminate\Support\Collection;

/**
 * "Give a gift" and "Send a message" for learners, used on the users list
 * (one or many at once) and on a learner's page. The learner sees it on
 * their home screen and gets it on their phone if notifications are on.
 */
class LearnerActions
{
    public static function giftForm(): array
    {
        return [
            Forms\Components\TextInput::make('gems')
                ->label('Gems')
                ->numeric()
                ->minValue(0)
                ->maxValue(10000)
                ->default(50)
                ->required(),
            Forms\Components\TextInput::make('points')
                ->label('Points (optional)')
                ->helperText('Points count towards badges.')
                ->numeric()
                ->minValue(0)
                ->maxValue(10000)
                ->default(0),
            Forms\Components\Textarea::make('message')
                ->label('Message to the learner (optional)')
                ->placeholder('e.g. ማሻአላህ! 30 ቀን ሳያቋርጡ ተምረዋል — ይህ ስጦታ ለእርስዎ ነው።')
                ->rows(2)
                ->maxLength(300),
        ];
    }

    public static function messageForm(): array
    {
        return [
            Forms\Components\TextInput::make('title')->required()->maxLength(80),
            Forms\Components\Textarea::make('body')->label('Message')->required()->rows(3)->maxLength(300),
        ];
    }

    /** @param  Collection<int, User>|User  $users */
    public static function giveGift(Collection|User $users, array $data): void
    {
        $users = $users instanceof User ? collect([$users]) : $users;
        $gamification = app(GamificationService::class);

        foreach ($users as $user) {
            $gamification->gift($user, (int) $data['gems'], (int) ($data['points'] ?? 0), (string) ($data['message'] ?? ''), auth()->user());
            $user->notify(new GiftReceived((int) $data['gems'], (int) ($data['points'] ?? 0), (string) ($data['message'] ?? '')));
        }

        Notification::make()
            ->title($users->count() === 1 ? 'Gift sent to '.$users->first()->name : 'Gift sent to '.$users->count().' learners')
            ->success()
            ->send();
    }

    /** @param  Collection<int, User>|User  $users */
    public static function sendMessage(Collection|User $users, array $data): void
    {
        $users = $users instanceof User ? collect([$users]) : $users;

        foreach ($users as $user) {
            $user->notify(new TeamMessage($data['title'], $data['body']));
        }

        Notification::make()
            ->title('Message sent to '.$users->count().' '.str('learner')->plural($users->count()))
            ->success()
            ->send();
    }
}
