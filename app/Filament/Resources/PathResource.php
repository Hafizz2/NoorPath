<?php

namespace App\Filament\Resources;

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

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('title')
                    ->required()
                    ->maxLength(255)
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (string $operation, $state, Forms\Set $set) {
                        if ($operation === 'create') {
                            $set('slug', str($state)->slug());
                        }
                    }),
                Forms\Components\TextInput::make('slug')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(255),
                Forms\Components\Textarea::make('description')
                    ->rows(3)
                    ->columnSpanFull(),
                Forms\Components\FileUpload::make('cover_image')
                    ->label('Cover image')
                    ->image()
                    ->disk('public')
                    ->directory('paths/covers')
                    ->imageEditor()
                    ->imageEditorAspectRatios(['16:9'])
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
                    ->helperText('The icon shown on this chapter\'s map badge.'),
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
                Forms\Components\TextInput::make('order')
                    ->numeric()
                    ->default(0)
                    ->required(),
                Forms\Components\Toggle::make('is_published')
                    ->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('order')
            ->defaultSort('order')
            ->columns([
                Tables\Columns\TextColumn::make('order')->sortable(),
                Tables\Columns\TextColumn::make('title')->searchable(),
                Tables\Columns\TextColumn::make('slug'),
                Tables\Columns\TextColumn::make('levels_count')->counts('levels')->label('Levels'),
                Tables\Columns\IconColumn::make('is_published')->boolean(),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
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
