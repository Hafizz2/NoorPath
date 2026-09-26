<?php

namespace App\Filament\Resources\LessonResource\Pages;

use App\Filament\Concerns\PreparesContentBlocks;
use App\Filament\Resources\LessonResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;
use Filament\Resources\Pages\CreateRecord\Concerns\Translatable;

class CreateLesson extends CreateRecord
{
    use PreparesContentBlocks;
    use Translatable;

    protected static string $resource = LessonResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\LocaleSwitcher::make(),
        ];
    }
}
