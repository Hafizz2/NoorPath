<?php

namespace App\Filament\Resources;

use App\Filament\AdminFields;
use App\Filament\ContentBlocks;
use App\Filament\ImageUpload;
use App\Filament\Resources\LessonResource\Pages;
use App\Filament\Resources\LessonResource\RelationManagers;
use App\Models\Lesson;
use App\Models\Level;
use App\Models\Path;
use App\Support\Languages;
use App\Support\LessonHealth;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Concerns\Translatable;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

class LessonResource extends Resource
{
    use Translatable;

    protected static ?string $model = Lesson::class;

    protected static ?string $navigationIcon = 'heroicon-o-academic-cap';

    protected static ?string $navigationGroup = 'Content';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'All lessons';

    public static function form(Form $form): Form
    {
        return $form
            ->columns(3)
            ->schema([
                Forms\Components\Group::make([
                    Forms\Components\Section::make('Lesson')
                        ->schema([
                            Forms\Components\TextInput::make('title')
                                ->required()
                                ->maxLength(255),
                            Forms\Components\Textarea::make('summary')
                                ->label('One-line summary')
                                ->helperText('Shown under the title on the journey map.')
                                ->rows(2),
                            ImageUpload::make('cover_image', 'lessons/covers')
                                ->label('Cover image')
                                ->imageEditor()
                                ->imageEditorAspectRatios(['16:9']),
                        ]),

                    Forms\Components\Section::make('Content')
                        ->description('Build the lesson from blocks, top to bottom. Click "Add block" and pick what to add — each block shows only the fields it needs. Steps are numbered automatically.')
                        ->schema([
                            ContentBlocks::make('lessons/media'),
                        ]),
                ])->columnSpan(['lg' => 2]),

                Forms\Components\Group::make([
                    Forms\Components\Section::make('Checklist')
                        ->description('Updates when you save.')
                        ->visibleOn('edit')
                        ->schema([
                            Forms\Components\Placeholder::make('health')
                                ->hiddenLabel()
                                ->content(fn (?Lesson $record) => $record ? static::checklist($record) : null),
                        ]),

                    Forms\Components\Section::make('Phone preview')
                        ->description('See the lesson as learners will, while you write. It floats in the corner of the screen.')
                        ->visibleOn('edit')
                        ->schema([
                            Forms\Components\View::make('filament.phone-preview'),
                        ]),

                    Forms\Components\Section::make('Publishing')
                        ->schema([
                            AdminFields::published(),
                            Forms\Components\Select::make('level_id')
                                ->label('Level')
                                ->options(fn () => Level::query()->with('path')->get()
                                    ->sortBy(fn (Level $level) => sprintf('%05d-%05d', $level->path->order, $level->order))
                                    ->groupBy(fn (Level $level) => $level->path->getTranslation('title', app()->getLocale()))
                                    ->map(fn ($levels) => $levels->mapWithKeys(fn (Level $level) => [$level->id => $level->getTranslation('title', app()->getLocale())]))
                                    ->toArray())
                                ->default(fn () => request()->integer('level') ?: null)
                                ->required()
                                ->searchable(),
                            Forms\Components\TextInput::make('points')
                                ->label('Points for finishing')
                                ->numeric()
                                ->minValue(0)
                                ->default(10)
                                ->required(),
                        ]),

                    Forms\Components\Section::make('Quiz settings')
                        ->description('Write the questions on the "Quiz questions" tab above. People can retry as often as they like.')
                        ->relationship('quiz')
                        ->visibleOn('edit')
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

                    AdminFields::advanced([
                        AdminFields::slug('lesson', fn (?Lesson $record, Forms\Get $get) => Lesson::query()->where('level_id', $get('level_id'))),
                        Forms\Components\TextInput::make('order')
                            ->label('Position in its level')
                            ->helperText('Easier: drag it in the Course Builder.')
                            ->numeric()
                            ->default(fn () => (int) Lesson::where('level_id', request()->integer('level'))->max('order') + 1)
                            ->required(),
                    ]),

                ])->columnSpan(['lg' => 1]),
            ]);
    }

    /** The "what's left" list beside the editor (see LessonHealth). */
    public static function checklist(Lesson $lesson): HtmlString
    {
        $health = LessonHealth::check($lesson);

        $done = array_filter([
            $health['blocks'] > 0 ? $health['blocks'].' content '.str('block')->plural($health['blocks']) : null,
            $health['questions'] > 0 ? $health['questions'].' quiz '.str('question')->plural($health['questions']) : null,
            ...collect($health['languages'])->filter()->keys()->map(fn ($code) => 'Written in '.Languages::name($code))->all(),
        ]);

        $line = fn (string $text, bool $ok) => '<li style="display:flex;gap:8px;align-items:flex-start;padding:3px 0;">'
            .'<span style="color:rgb(var('.($ok ? '--success-600' : '--warning-600').'));font-weight:800;">'.($ok ? '✓' : '!').'</span>'
            .'<span>'.e($text).'</span></li>';

        $html = '<ul style="font-size:14px;line-height:1.4;">'
            .implode('', array_map(fn ($text) => $line($text, true), $done))
            .implode('', array_map(fn ($text) => $line($text, false), $health['issues']))
            .'</ul>';

        if ($health['ready']) {
            $html .= '<p style="margin-top:8px;font-size:13px;font-weight:700;color:rgb(var(--success-600));">Ready to publish.</p>';
        }

        return new HtmlString($html);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('order')
            ->description('Every lesson in one searchable list. To add or reorder lessons, use the Course Builder.')
            ->columns([
                Tables\Columns\TextColumn::make('title')->searchable()->wrap(),
                Tables\Columns\TextColumn::make('level.path.title')->label('Journey'),
                Tables\Columns\TextColumn::make('level.title')->label('Level'),
                Tables\Columns\TextColumn::make('questions_count')->counts('questions')->label('Quiz questions')->badge()
                    ->color(fn (int $state) => $state >= LessonHealth::MIN_QUESTIONS ? 'success' : 'warning'),
                Tables\Columns\IconColumn::make('is_published')->label('Published')->boolean(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('path')
                    ->label('Journey')
                    ->relationship('level.path', 'slug')
                    ->getOptionLabelFromRecordUsing(fn (Path $record) => $record->getTranslation('title', app()->getLocale())),
                Tables\Filters\Filter::make('no_questions')
                    ->label('No quiz questions yet')
                    ->query(fn ($query) => $query->doesntHave('questions')),
                Tables\Filters\TernaryFilter::make('is_published')
                    ->label('Published'),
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
