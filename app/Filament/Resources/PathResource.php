<?php

namespace App\Filament\Resources;

use App\Filament\AdminFields;
use App\Filament\ImageUpload;
use App\Filament\Pages\CourseBuilder;
use App\Filament\Resources\PathResource\Pages;
use App\Filament\Resources\PathResource\RelationManagers\LevelsRelationManager;
use App\Models\Path;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Concerns\Translatable;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class PathResource extends Resource
{
    use Translatable;

    protected static ?string $model = Path::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationGroup = 'Content';

    protected static ?string $navigationLabel = 'Journeys';

    protected static ?string $modelLabel = 'journey';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                ...static::basicFields(),
                ImageUpload::make('cover_image', 'paths/covers')
                    ->label('Cover image')
                    ->imageEditor()
                    ->imageEditorAspectRatios(['16:9'])
                    ->columnSpanFull(),
                AdminFields::published(),
                AdminFields::advanced([
                    AdminFields::slug('journey', fn () => Path::query()),
                    Forms\Components\TextInput::make('order')
                        ->label('Position')
                        ->helperText('Easier: drag journeys in the list.')
                        ->numeric()
                        ->default(fn () => (int) Path::max('order') + 1)
                        ->required(),
                ]),
            ]);
    }

    /** Title, description, icon and color — also the Course Builder's "New journey" form. */
    public static function basicFields(): array
    {
        return [
            Forms\Components\TextInput::make('title')
                ->required()
                ->maxLength(255),
            Forms\Components\Textarea::make('description')
                ->rows(3)
                ->columnSpanFull(),
            Forms\Components\Select::make('icon')
                ->label('Map icon')
                ->options([
                    'book' => 'Book',
                    'moon' => 'Moon (faith)',
                    'droplet' => 'Droplet (purity)',
                    'building' => 'Building (prayer / sacred place)',
                    'sun' => 'Sun (fasting / new beginnings)',
                    'heart' => 'Heart (charity)',
                    'gem' => 'Gem (hajj)',
                    'coin' => 'Coin (business)',
                    'plate' => 'Plate (food)',
                    'shirt' => 'Shirt (clothing)',
                    'users' => 'Users (family)',
                    'sparkle' => 'Sparkle (character)',
                ])
                ->default('book')
                ->required()
                ->helperText('The icon shown on this journey\'s map badge.'),
            Forms\Components\Select::make('color')
                ->label('Theme color')
                ->options([
                    'rose' => 'Rose',
                    'orange' => 'Orange',
                    'amber' => 'Amber',
                    'emerald' => 'Emerald',
                    'teal' => 'Teal',
                    'sky' => 'Sky',
                    'indigo' => 'Indigo',
                    'violet' => 'Violet',
                    'fuchsia' => 'Fuchsia',
                ])
                ->default('sky'),
        ];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('order')
            ->defaultSort('order')
            ->columns([
                Tables\Columns\TextColumn::make('order')->label('#')->sortable(),
                Tables\Columns\TextColumn::make('title')->searchable(),
                Tables\Columns\TextColumn::make('levels_count')->counts('levels')->label('Levels'),
                Tables\Columns\IconColumn::make('is_published')->label('Published')->boolean(),
            ])
            ->actions([
                Tables\Actions\Action::make('lessons')
                    ->label('Open in Course Builder')
                    ->icon('heroicon-o-squares-2x2')
                    ->url(fn (Path $record) => CourseBuilder::getUrl(['journey' => $record->id])),
                Tables\Actions\EditAction::make()->label('Settings'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            LevelsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPaths::route('/'),
            'create' => Pages\CreatePath::route('/create'),
            'edit' => Pages\EditPath::route('/{record}/edit'),
        ];
    }
}
