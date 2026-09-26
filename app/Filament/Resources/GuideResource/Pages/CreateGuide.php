<?php

namespace App\Filament\Resources\GuideResource\Pages;

use App\Filament\Concerns\PreparesContentBlocks;
use App\Filament\Resources\GuideResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;
use Filament\Resources\Pages\CreateRecord\Concerns\Translatable;

class CreateGuide extends CreateRecord
{
    use PreparesContentBlocks;
    use Translatable;

    protected static string $resource = GuideResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\LocaleSwitcher::make(),
        ];
    }
}
