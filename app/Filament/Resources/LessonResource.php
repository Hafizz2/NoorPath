<?php

namespace App\Filament\Resources;

use App\Filament\ContentBlocks;
use App\Filament\ImageUpload;
use App\Filament\Resources\LessonResource\Pages;
use App\Filament\Resources\LessonResource\RelationManagers;
use App\Models\Lesson;
use App\Models\Level;
use App\Models\Path;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Concerns\Translatable;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class LessonResource extends Resource
{
    use Translatable;

    protected static ?string $model = Lesson::class;

    protected static ?string $navigationIcon = 'heroicon-o-academic-cap';

    protected static ?string $navigationGroup = 'Content';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Lesson')
                    ->schema([
                        Forms\Components\Select::make('level_id')
                            ->label('Level')
                            ->options(fn () => Level::query()->with('path')->orderBy('order')->get()
                                ->mapWithKeys(fn (Level $level) => [
                                    $level->id => $level->path->getTranslation('title', app()->getLocale()).' — '.$level->getTranslation('title', app()->getLocale()),
                                ]))
                            ->required()
                            ->searchable(),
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
                            ->maxLength(255),
                        Forms\Components\Textarea::make('summary')
                            ->rows(2)
                            ->columnSpanFull(),
                        ImageUpload::make('cover_image', 'lessons/covers')
                            ->label('Cover image')
                            ->imageEditor()
                            ->imageEditorAspectRatios(['16:9'])
                            ->columnSpanFull(),
                        Forms\Components\Select::make('status')
                            ->options(['skeleton' => 'Skeleton', 'complete' => 'Complete'])
                            ->default('skeleton')
                            ->required(),
                        Forms\Components\TextInput::make('points')
                            ->numeric()
                            ->default(10)
                            ->required(),
                        Forms\Components\TextInput::make('order')
                            ->numeric()
                            ->default(0)
                            ->required(),
                        Forms\Components\Toggle::make('is_published')
                            ->default(true),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Quiz')
                    ->description('Write the questions on the "Quiz questions" tab above. People can retry as often as they like.')
                    ->relationship('quiz')
                    ->visibleOn('edit')
                    ->collapsible()
                    ->schema([
                        Forms\Components\TextInput::make('pass_percent')
                            ->label('Pass mark')
                            ->helperText('Score needed to complete the lesson.')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->suffix('%')
                            ->default(60)
                            ->required(),
                    ]),

                Forms\Components\Section::make('Content')
                    ->description('Build the lesson from blocks, top to bottom. Click "Add block" and choose what to add — each block shows only the fields it needs. Steps are numbered automatically.')
                    ->schema([
                        ContentBlocks::make('lessons/media'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('order')
            ->columns([
                Tables\Columns\TextColumn::make('level.path.title')->label('Path'),
                Tables\Columns\TextColumn::make('level.title')->label('Level'),
                Tables\Columns\TextColumn::make('title'),
                Tables\Columns\TextColumn::make('questions_count')->counts('questions')->label('Quiz questions')->badge()
                    ->color(fn (int $state) => $state > 0 ? 'success' : 'warning'),
                Tables\Columns\TextColumn::make('status')->badge()
                    ->color(fn (string $state) => $state === 'complete' ? 'success' : 'gray'),
                Tables\Columns\IconColumn::make('is_published')->boolean(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('path')
                    ->label('Journey')
                    ->relationship('level.path', 'slug')
                    ->getOptionLabelFromRecordUsing(fn (Path $record) => $record->getTranslation('title', app()->getLocale())),
                Tables\Filters\Filter::make('no_questions')
                    ->label('No quiz questions yet')
                    ->query(fn ($query) => $query->doesntHave('questions')),
            ])
            ->actions([
                Tables\Actions\Action::make('quiz')
                    ->label('Quiz')
                    ->icon('heroicon-o-question-mark-circle')
                    ->url(fn (Lesson $record) => static::getUrl('edit', ['record' => $record, 'activeRelationManager' => 0])),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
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
            RelationManagers\QuestionsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListLessons::route('/'),
            'create' => Pages\CreateLesson::route('/create'),
            'edit' => Pages\EditLesson::route('/{record}/edit'),
        ];
    }
}
