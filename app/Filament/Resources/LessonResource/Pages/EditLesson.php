<?php

namespace App\Filament\Resources\LessonResource\Pages;

use App\Filament\Concerns\PreparesContentBlocks;
use App\Filament\Resources\LessonResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Filament\Resources\Pages\EditRecord\Concerns\Translatable;

class EditLesson extends EditRecord
{
    use PreparesContentBlocks;
    use Translatable;

    protected static string $resource = LessonResource::class;

    public function hasCombinedRelationManagerTabsWithContent(): bool
    {
        return true;
    }

    public function getContentTabLabel(): ?string
    {
        return 'Lesson';
    }

    public function getContentTabIcon(): ?string
    {
        return 'heroicon-o-book-open';
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\LocaleSwitcher::make(),
            Actions\DeleteAction::make(),
        ];
    }
}
