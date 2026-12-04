<?php

namespace App\Filament\Resources\AnnouncementResource\Pages;

use App\Filament\Resources\AnnouncementResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Filament\Resources\Pages\EditRecord\Concerns\Translatable;

class EditAnnouncement extends EditRecord
{
    use Translatable;

    protected static string $resource = AnnouncementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\LocaleSwitcher::make(),
            Actions\DeleteAction::make(),
        ];
    }

    /** Marked "send as a push notification" and published now: send it (after the page has answered). */
    protected function afterSave(): void
    {
        $announcement = $this->record;
        dispatch(fn () => $announcement->fresh()?->sendPush())->afterResponse();
    }
}
