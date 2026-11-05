<?php

namespace App\Filament\Resources\LessonResource\Pages;

use App\Filament\Concerns\HasPhonePreview;
use App\Filament\Concerns\PreparesContentBlocks;
use App\Filament\Pages\CourseBuilder;
use App\Filament\Resources\LessonResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Filament\Resources\Pages\EditRecord\Concerns\Translatable;

class EditLesson extends EditRecord
{
    use HasPhonePreview;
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
            Actions\Action::make('builder')
                ->label('Course Builder')
                ->icon('heroicon-m-arrow-uturn-left')
                ->color('gray')
                ->url(fn () => CourseBuilder::getUrl(['journey' => $this->record->level?->path_id])),
            Actions\Action::make('preview')
                ->label('Preview in the app')
                ->icon('heroicon-m-arrow-top-right-on-square')
                ->color('gray')
                ->url(fn () => route('lessons.show', $this->record), shouldOpenInNewTab: true),
            Actions\LocaleSwitcher::make(),
            Actions\DeleteAction::make(),
        ];
    }
}
