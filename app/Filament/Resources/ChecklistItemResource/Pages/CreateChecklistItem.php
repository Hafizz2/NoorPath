<?php

namespace App\Filament\Resources\ChecklistItemResource\Pages;

use App\Filament\Resources\ChecklistItemResource;
use Filament\Resources\Pages\CreateRecord;
use Filament\Resources\Pages\CreateRecord\Concerns\Translatable;

class CreateChecklistItem extends CreateRecord
{
    use Translatable;

    protected static string $resource = ChecklistItemResource::class;
}
