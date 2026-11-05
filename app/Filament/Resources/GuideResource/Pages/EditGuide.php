<?php

namespace App\Filament\Resources\GuideResource\Pages;

use App\Filament\Concerns\HasPhonePreview;
use App\Filament\Concerns\PreparesContentBlocks;
use App\Filament\Resources\GuideResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Filament\Resources\Pages\EditRecord\Concerns\Translatable;

class EditGuide extends EditRecord
{
    use HasPhonePreview;
    use PreparesContentBlocks;
    use Translatable;

    protected static string $resource = GuideResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\LocaleSwitcher::make(),
            Actions\Action::make('view')
                ->icon('heroicon-o-eye')
                ->url(fn () => route('guides.show', $this->record))
                ->openUrlInNewTab(),
            Actions\DeleteAction::make(),
        ];
    }
}
