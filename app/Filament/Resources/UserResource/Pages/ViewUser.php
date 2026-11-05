<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\LearnerActions;
use App\Filament\Resources\UserResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

/** One learner's progress: their numbers, lessons and points history — and a gift button. */
class ViewUser extends ViewRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('gift')
                ->label('Give a gift')
                ->icon('heroicon-o-gift')
                ->color('warning')
                ->modalWidth('md')
                ->form(LearnerActions::giftForm())
                ->action(function (array $data) {
                    LearnerActions::giveGift($this->record, $data);
                    $this->record->refresh();
                }),
            Actions\Action::make('message')
                ->label('Send a message')
                ->icon('heroicon-o-chat-bubble-left-ellipsis')
                ->color('gray')
                ->form(LearnerActions::messageForm())
                ->action(fn (array $data) => LearnerActions::sendMessage($this->record, $data)),
            Actions\EditAction::make()->color('gray'),
        ];
    }
}
