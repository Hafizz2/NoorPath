<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LessonResource\Pages;
use App\Filament\Resources\QuizResource;
use App\Models\Lesson;
use App\Models\Level;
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

    protected static bool $shouldRegisterNavigation = false;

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
                        Forms\Components\FileUpload::make('cover_image')
                            ->label('Cover image')
                            ->image()
                            ->disk('public')
                            ->directory('lessons/covers')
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

                Forms\Components\Section::make('Content')
                    ->description('Build the lesson article from blocks, in the order they should read. This mirrors the Noor Path lesson screen exactly — each block type below maps to one visual element on the page.')
                    ->schema([
                        Forms\Components\Repeater::make('content')
                            ->schema([
                                Forms\Components\Select::make('type')
                                    ->options([
                                        'hero' => 'Hero (title banner at the top)',
                                        'paragraph' => 'Paragraph',
                                        'heading' => 'Heading',
                                        'quote' => 'Pull quote (Qur\'an / hadith)',
                                        'video' => 'Video',
                                        'step' => 'Numbered step',
                                        'divider' => 'Divider line',
                                        'image' => 'Image',
                                        'note' => 'Callout note ("Good to know")',
                                        'arabic' => 'Arabic + transliteration + meaning',
                                        'list' => 'Bulleted list',
                                        'next' => 'Next lesson link',
                                    ])
                                    ->default('paragraph')
                                    ->live()
                                    ->required()
                                    ->columnSpanFull(),

                                // hero
                                Forms\Components\TextInput::make('eyebrow')
                                    ->label('Eyebrow label (e.g. "Purification · Level 6")')
                                    ->maxLength(255)
                                    ->visible(fn (Forms\Get $get) => $get('type') === 'hero'),
                                Forms\Components\TextInput::make('title')
                                    ->label('Hero title')
                                    ->maxLength(255)
                                    ->required(fn (Forms\Get $get) => $get('type') === 'hero')
                                    ->visible(fn (Forms\Get $get) => $get('type') === 'hero'),
                                Forms\Components\FileUpload::make('image')
                                    ->label('Hero image (defaults to the lesson cover image if left empty)')
                                    ->image()
                                    ->disk('public')
                                    ->directory('lessons/media')
                                    ->visible(fn (Forms\Get $get) => $get('type') === 'hero'),
                                Forms\Components\TextInput::make('read_time')
                                    ->label('Read time (e.g. "8 min read")')
                                    ->maxLength(50)
                                    ->visible(fn (Forms\Get $get) => $get('type') === 'hero'),
                                Forms\Components\Toggle::make('has_video')
                                    ->label('Show "Video" badge')
                                    ->visible(fn (Forms\Get $get) => $get('type') === 'hero'),
                                Forms\Components\TextInput::make('steps')
                                    ->label('Step count (shown as "N steps"; leave blank to hide)')
                                    ->numeric()
                                    ->visible(fn (Forms\Get $get) => $get('type') === 'hero'),

                                // paragraph
                                Forms\Components\Textarea::make('text')
                                    ->label('Paragraph text')
                                    ->rows(4)
                                    ->required(fn (Forms\Get $get) => $get('type') === 'paragraph')
                                    ->visible(fn (Forms\Get $get) => $get('type') === 'paragraph')
                                    ->columnSpanFull(),
                                Forms\Components\Toggle::make('lead')
                                    ->label('Lead paragraph (larger, brighter text — use for the opening line)')
                                    ->visible(fn (Forms\Get $get) => $get('type') === 'paragraph'),

                                // heading
                                Forms\Components\TextInput::make('text')
                                    ->label('Heading text')
                                    ->maxLength(255)
                                    ->required(fn (Forms\Get $get) => $get('type') === 'heading')
                                    ->visible(fn (Forms\Get $get) => $get('type') === 'heading'),

                                // quote
                                Forms\Components\Textarea::make('text')
                                    ->label('Quote text')
                                    ->rows(3)
                                    ->required(fn (Forms\Get $get) => $get('type') === 'quote')
                                    ->visible(fn (Forms\Get $get) => $get('type') === 'quote')
                                    ->columnSpanFull(),
                                Forms\Components\TextInput::make('citation')
                                    ->label('Citation (e.g. "Qur\'an · Al-Ma\'idah 5:6")')
                                    ->maxLength(255)
                                    ->visible(fn (Forms\Get $get) => in_array($get('type'), ['quote', 'arabic'], true)),

                                // video
                                Forms\Components\FileUpload::make('poster')
                                    ->label('Video poster image')
                                    ->image()
                                    ->disk('public')
                                    ->directory('lessons/media')
                                    ->required(fn (Forms\Get $get) => $get('type') === 'video')
                                    ->visible(fn (Forms\Get $get) => $get('type') === 'video'),
                                Forms\Components\TextInput::make('duration')
                                    ->label('Duration label (e.g. "4:32")')
                                    ->maxLength(20)
                                    ->visible(fn (Forms\Get $get) => $get('type') === 'video'),

                                // step
                                Forms\Components\TextInput::make('number')
                                    ->label('Step number')
                                    ->numeric()
                                    ->required(fn (Forms\Get $get) => $get('type') === 'step')
                                    ->visible(fn (Forms\Get $get) => $get('type') === 'step'),
                                Forms\Components\TextInput::make('title')
                                    ->label('Step title')
                                    ->maxLength(255)
                                    ->required(fn (Forms\Get $get) => $get('type') === 'step')
                                    ->visible(fn (Forms\Get $get) => $get('type') === 'step'),
                                Forms\Components\TextInput::make('badge')
                                    ->label('Badge (e.g. "ONCE" or "3 TIMES")')
                                    ->maxLength(30)
                                    ->visible(fn (Forms\Get $get) => $get('type') === 'step'),
                                Forms\Components\Textarea::make('text')
                                    ->label('Step instructions')
                                    ->rows(3)
                                    ->required(fn (Forms\Get $get) => $get('type') === 'step')
                                    ->visible(fn (Forms\Get $get) => $get('type') === 'step')
                                    ->columnSpanFull(),

                                // image
                                Forms\Components\FileUpload::make('url')
                                    ->label('Image')
                                    ->image()
                                    ->disk('public')
                                    ->directory('lessons/media')
                                    ->required(fn (Forms\Get $get) => $get('type') === 'image')
                                    ->visible(fn (Forms\Get $get) => $get('type') === 'image'),
                                Forms\Components\TextInput::make('caption')
                                    ->label('Caption')
                                    ->maxLength(255)
                                    ->visible(fn (Forms\Get $get) => in_array($get('type'), ['image', 'video'], true)),

                                // note
                                Forms\Components\TextInput::make('label')
                                    ->label('Note label')
                                    ->default('Good to know')
                                    ->maxLength(50)
                                    ->visible(fn (Forms\Get $get) => $get('type') === 'note'),
                                Forms\Components\Textarea::make('text')
                                    ->label('Note text')
                                    ->rows(3)
                                    ->required(fn (Forms\Get $get) => $get('type') === 'note')
                                    ->visible(fn (Forms\Get $get) => $get('type') === 'note')
                                    ->columnSpanFull(),

                                // arabic
                                Forms\Components\Textarea::make('arabic')
                                    ->label('Arabic text')
                                    ->rows(2)
                                    ->required(fn (Forms\Get $get) => $get('type') === 'arabic')
                                    ->visible(fn (Forms\Get $get) => $get('type') === 'arabic')
                                    ->columnSpanFull(),
                                Forms\Components\Textarea::make('transliteration')
                                    ->label('Transliteration')
                                    ->rows(2)
                                    ->visible(fn (Forms\Get $get) => $get('type') === 'arabic')
                                    ->columnSpanFull(),
                                Forms\Components\Textarea::make('translation')
                                    ->label('English meaning')
                                    ->rows(2)
                                    ->visible(fn (Forms\Get $get) => $get('type') === 'arabic')
                                    ->columnSpanFull(),

                                // list
                                Forms\Components\Repeater::make('items')
                                    ->label('List items')
                                    ->schema([
                                        Forms\Components\TextInput::make('bold')
                                            ->label('Bold lead-in')
                                            ->maxLength(100),
                                        Forms\Components\TextInput::make('text')
                                            ->label('Rest of the line')
                                            ->maxLength(255),
                                    ])
                                    ->columns(2)
                                    ->addActionLabel('Add item')
                                    ->visible(fn (Forms\Get $get) => $get('type') === 'list')
                                    ->columnSpanFull(),

                                // next
                                Forms\Components\TextInput::make('title')
                                    ->label('Next lesson title')
                                    ->maxLength(255)
                                    ->required(fn (Forms\Get $get) => $get('type') === 'next')
                                    ->visible(fn (Forms\Get $get) => $get('type') === 'next'),
                            ])
                            ->itemLabel(fn (array $state) => match ($state['type'] ?? 'paragraph') {
                                'hero' => 'Hero — '.($state['title'] ?? ''),
                                'paragraph' => 'Paragraph',
                                'heading' => 'Heading — '.($state['text'] ?? ''),
                                'quote' => 'Quote',
                                'video' => 'Video',
                                'step' => 'Step '.($state['number'] ?? '?').' — '.($state['title'] ?? ''),
                                'divider' => 'Divider',
                                'image' => 'Image',
                                'note' => 'Note',
                                'arabic' => 'Arabic passage',
                                'list' => 'List',
                                'next' => 'Next lesson link',
                                default => 'Block',
                            })
                            ->addActionLabel('Add block')
                            ->collapsible()
                            ->columnSpanFull(),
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
                Tables\Columns\TextColumn::make('status')->badge()
                    ->color(fn (string $state) => $state === 'complete' ? 'success' : 'gray'),
                Tables\Columns\IconColumn::make('is_published')->boolean(),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\Action::make('manageQuiz')
                    ->label('Manage Quiz')
                    ->icon('heroicon-o-question-mark-circle')
                    ->url(fn (Lesson $record) => QuizResource::getUrl('edit', ['record' => $record->quiz->id])),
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
            'index' => Pages\ListLessons::route('/'),
            'create' => Pages\CreateLesson::route('/create'),
            'edit' => Pages\EditLesson::route('/{record}/edit'),
        ];
    }
}
