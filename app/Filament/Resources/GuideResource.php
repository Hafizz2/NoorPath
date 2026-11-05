<?php

namespace App\Filament\Resources;

use App\Filament\AdminFields;
use App\Filament\ContentBlocks;
use App\Filament\ImageUpload;
use App\Filament\Resources\GuideResource\Pages;
use App\Models\Guide;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Concerns\Translatable;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class GuideResource extends Resource
{
    use Translatable;

    protected static ?string $model = Guide::class;

    protected static ?string $navigationIcon = 'heroicon-o-book-open';

    protected static ?string $navigationGroup = 'Content';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Guide')
                    ->description('A standalone how-to (e.g. "How to pray") that people can open any time, outside the journey.')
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
                        Forms\Components\Select::make('category')
                            ->options(Guide::categories())
                            ->required()
                            ->native(false),
                        Forms\Components\Textarea::make('summary')
                            ->label('One-line summary')
                            ->rows(2)
                            ->maxLength(255)
                            ->columnSpanFull(),
                        ImageUpload::make('cover_image', 'guides/covers')
                            ->label('Cover image')
                            ->imageEditor()
                            ->imageEditorAspectRatios(['16:9'])
                            ->columnSpanFull(),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Content')
                    ->description('Build the guide from blocks, top to bottom. Use a "Step" block for each step — they are numbered automatically.')
                    ->schema([
                        Forms\Components\View::make('filament.phone-preview')->visibleOn('edit'),
                        ContentBlocks::make('guides/media'),
                    ]),

                Forms\Components\Section::make('Publishing')
                    ->schema([
                        AdminFields::published('Published'),
                        Forms\Components\Toggle::make('is_featured')
                            ->label('Feature on the home screen'),
                        Forms\Components\TextInput::make('slug')
                            ->label('URL name')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),
                        Forms\Components\TextInput::make('order')
                            ->numeric()
                            ->default(0)
                            ->helperText('Lower numbers show first.'),
                    ])
                    ->columns(2)
                    ->collapsible(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('order')
            ->reorderable('order')
            ->columns([
                Tables\Columns\TextColumn::make('title')->searchable(),
                Tables\Columns\TextColumn::make('category')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => Guide::categories()[$state] ?? $state),
                Tables\Columns\IconColumn::make('is_featured')->label('Featured')->boolean(),
                Tables\Columns\IconColumn::make('is_published')->label('Published')->boolean(),
                Tables\Columns\TextColumn::make('updated_at')->since()->label('Updated'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category')->options(Guide::categories()),
            ])
            ->actions([
                Tables\Actions\Action::make('view')
                    ->icon('heroicon-o-eye')
                    ->url(fn (Guide $record) => route('guides.show', $record))
                    ->openUrlInNewTab(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListGuides::route('/'),
            'create' => Pages\CreateGuide::route('/create'),
            'edit' => Pages\EditGuide::route('/{record}/edit'),
        ];
    }
}
