<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SearchMissResource\Pages;
use App\Models\SearchMiss;
use App\Support\Languages;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * What people searched for in the app and found nothing. Each row is a hint:
 * add the word to Search words, or write the missing lesson or guide.
 */
class SearchMissResource extends Resource
{
    protected static ?string $model = SearchMiss::class;

    protected static ?string $navigationIcon = 'heroicon-o-question-mark-circle';

    protected static ?string $navigationGroup = 'Settings';

    protected static ?string $navigationLabel = 'Searches with no results';

    protected static ?string $modelLabel = 'search with no results';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('count', 'desc')
            ->description('Most-searched first. Add the word to "Search words" if a lesson already covers it, or write the missing content.')
            ->columns([
                Tables\Columns\TextColumn::make('query')->label('Searched for')->searchable()->weight('bold'),
                Tables\Columns\TextColumn::make('count')->label('Times')->sortable(),
                Tables\Columns\TextColumn::make('locale')->label('Language')
                    ->formatStateUsing(fn (string $state) => Languages::all()[$state] ?? $state),
                Tables\Columns\TextColumn::make('last_searched_at')->label('Last searched')->since()->sortable(),
            ])
            ->actions([
                Tables\Actions\DeleteAction::make()->label('Done'),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSearchMisses::route('/'),
        ];
    }
}
