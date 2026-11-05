<?php

namespace App\Filament\Resources\LessonResource\Pages;

use App\Filament\Pages\CourseBuilder;
use App\Filament\Resources\LessonResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\Pages\ListRecords\Concerns\Translatable;

class ListLessons extends ListRecords
{
    use Translatable;

    protected static string $resource = LessonResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\LocaleSwitcher::make(),
            Actions\Action::make('builder')
                ->label('Open Course Builder')
                ->icon('heroicon-o-squares-2x2')
                ->url(CourseBuilder::getUrl()),
            Actions\CreateAction::make()->color('gray'),
        ];
    }
}
