<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ChecklistItemResource\Pages;
use App\Models\ChecklistItem;
use App\Models\Guide;
use App\Models\Lesson;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Concerns\Translatable;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ChecklistItemResource extends Resource
{
    use Translatable;

    protected static ?string $model = ChecklistItem::class;

    protected static ?string $navigationIcon = 'heroicon-o-check-circle';

    protected static ?string $navigationGroup = 'Gamification';

    protected static ?string $navigationLabel = 'Daily Checklist';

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
                    ->rows(2)
                    ->columnSpanFull(),
                Forms\Components\Select::make('guide_id')
                    ->label('Guide to read (optional)')
                    ->helperText('Shows a "Read" button next to this task that opens the guide — e.g. link "Morning adhkar" to the Morning adhkar guide.')
                    ->relationship('guide', 'slug')
                    ->getOptionLabelFromRecordUsing(fn (Guide $guide) => $guide->getTranslation('title', app()->getLocale()))
                    ->searchable(['slug'])
                    ->preload()
                    ->columnSpanFull(),
                Forms\Components\Select::make('lesson_id')
                    ->label('Linked lesson (optional)')
                    ->helperText('Used for the "Read" button when no guide is chosen.')
                    ->options(fn () => Lesson::query()->with('level.path')->orderBy('order')->get()
                        ->mapWithKeys(fn (Lesson $lesson) => [
                            $lesson->id => $lesson->level->path->getTranslation('title', app()->getLocale()).' — '.$lesson->getTranslation('title', app()->getLocale()),
                        ]))
                    ->searchable()
                    ->columnSpanFull(),
                Forms\Components\TextInput::make('points')
                    ->numeric()
                    ->default(5)
                    ->required(),
                Forms\Components\TextInput::make('order')
                    ->numeric()
                    ->default(0)
                    ->required(),
                Forms\Components\Toggle::make('is_active')
                    ->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('order')
            ->reorderable('order')
            ->columns([
                Tables\Columns\TextColumn::make('order'),
                Tables\Columns\TextColumn::make('title')->searchable(),
                Tables\Columns\TextColumn::make('guide.title')->label('Guide')->placeholder('—'),
                Tables\Columns\TextColumn::make('lesson.title')->label('Linked lesson')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('points'),
                Tables\Columns\IconColumn::make('is_active')->boolean(),
            ])
            ->actions([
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
            'index' => Pages\ListChecklistItems::route('/'),
            'create' => Pages\CreateChecklistItem::route('/create'),
            'edit' => Pages\EditChecklistItem::route('/{record}/edit'),
        ];
    }
}
