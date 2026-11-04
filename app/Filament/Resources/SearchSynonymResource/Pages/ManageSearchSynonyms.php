<?php

namespace App\Filament\Resources\SearchSynonymResource\Pages;

use App\Filament\Resources\SearchSynonymResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageSearchSynonyms extends ManageRecords
{
    protected static string $resource = SearchSynonymResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
