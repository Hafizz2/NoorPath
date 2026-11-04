<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SearchSynonymResource\Pages;
use App\Models\SearchSynonym;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

/** Settings → Search words: groups of words the app's search treats as the same. */
class SearchSynonymResource extends Resource
{
    protected static ?string $model = SearchSynonym::class;

    protected static ?string $navigationIcon = 'heroicon-o-magnifying-glass';

    protected static ?string $navigationGroup = 'Settings';

    protected static ?string $navigationLabel = 'Search words';

    protected static ?string $modelLabel = 'search word group';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TagsInput::make('terms')
                    ->label('Words that mean the same')
                    ->helperText('Type a word and press Enter. Add every spelling and language people might use, e.g. ሰላት, ሶላት, prayer, salah. Spelling variants like ሀ/ሐ/ኀ and ሰ/ሠ are already matched automatically.')
                    ->required()
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('terms')->label('Words')->badge()->separator(','),
                Tables\Columns\TextColumn::make('updated_at')->label('Changed')->since(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageSearchSynonyms::route('/'),
        ];
    }
}
