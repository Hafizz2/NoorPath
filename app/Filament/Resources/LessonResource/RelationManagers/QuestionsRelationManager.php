<?php

namespace App\Filament\Resources\LessonResource\RelationManagers;

use App\Filament\ImageUpload;
use App\Models\Question;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\RelationManagers\Concerns\Translatable;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * "Quiz questions" tab on the lesson editor: write the question, list the
 * answers, tick the right one and explain why.
 */
class QuestionsRelationManager extends RelationManager
{
    use Translatable;

    protected static string $relationship = 'questions';

    protected static ?string $title = 'Quiz questions';

    protected static ?string $icon = 'heroicon-o-question-mark-circle';

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        return (string) $ownerRecord->questions()->count();
    }

    public function form(Form $form): Form
    {
        return $form
            ->columns(1)
            ->schema([
                Forms\Components\Textarea::make('question')
                    ->label('Question')
                    ->placeholder('e.g. How many times do you wash your face in wudu?')
                    ->required()
                    ->rows(2)
                    ->maxLength(500),

                Forms\Components\Repeater::make('options')
                    ->label('Answers')
                    ->helperText('Add 2–6 answers. Keep them in the same order in every language.')
                    ->simple(
                        Forms\Components\TextInput::make('answer')
                            ->placeholder('Answer')
                            ->required()
                            ->maxLength(200),
                    )
                    ->minItems(2)
                    ->maxItems(6)
                    ->defaultItems(3)
                    ->reorderable(false)
                    ->addActionLabel('Add answer')
                    ->live(onBlur: true)
                    ->required(),

                Forms\Components\Radio::make('correct_index')
                    ->label('Which answer is correct?')
                    ->options(fn (Get $get): array => collect($get('options') ?? [])
                        ->values()
                        // Inside the form each answer row is {answer: "…"}.
                        ->map(fn ($row) => is_array($row) ? ($row['answer'] ?? '') : (string) $row)
                        ->mapWithKeys(fn (string $answer, int $i) => [$i => filled($answer) ? $answer : 'Answer '.($i + 1)])
                        ->all())
                    ->required()
                    ->validationMessages(['required' => 'Choose the correct answer.']),

                Forms\Components\Textarea::make('explanation')
                    ->label('Explanation')
                    ->helperText('Shown after they answer — say why the correct answer is right.')
                    ->rows(3)
                    ->maxLength(1000),

                Forms\Components\Section::make('Extras (optional)')
                    ->collapsed()
                    ->columns(2)
                    ->schema([
                        ImageUpload::make('image', 'questions', ImageUpload::CONTENT_WIDTH)
                            ->label('Picture shown with the question')
                            ->columnSpanFull(),
                        Forms\Components\Textarea::make('note_text')
                            ->label('Quote shown with the question')
                            ->placeholder('e.g. a Qur\'an verse or hadith')
                            ->rows(2)
                            ->columnSpanFull(),
                        Forms\Components\TextInput::make('note_citation')
                            ->label('Quote source')
                            ->placeholder('e.g. Qur\'an 5:6')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('points')
                            ->numeric()
                            ->minValue(1)
                            ->default(5)
                            ->required(),
                    ]),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('question')
            ->defaultSort('order')
            ->reorderable('order')
            ->emptyStateHeading('No questions yet')
            ->emptyStateDescription('Add a few questions to check what people learned. They can retry as often as they like.')
            ->emptyStateIcon('heroicon-o-question-mark-circle')
            ->columns([
                Tables\Columns\TextColumn::make('order')->label('#')->width('3rem'),
                Tables\Columns\TextColumn::make('question')->wrap()->limit(90),
                Tables\Columns\TextColumn::make('correct_answer')
                    ->label('Correct answer')
                    ->state(fn (Question $record) => $this->answersOf($record)[$record->correct_index] ?? '—')
                    ->color('success')
                    ->icon('heroicon-m-check-circle')
                    ->wrap(),
                Tables\Columns\TextColumn::make('answers_count')
                    ->label('Answers')
                    ->state(fn (Question $record) => count($this->answersOf($record))),
            ])
            ->headerActions([
                Tables\Actions\LocaleSwitcher::make(),
                Tables\Actions\CreateAction::make()
                    ->label('Add question')
                    ->modalHeading('Add question')
                    ->modalWidth('2xl')
                    ->createAnother(true)
                    ->mutateFormDataUsing(function (array $data): array {
                        // Questions hang off the lesson's quiz (created with the lesson).
                        $quiz = $this->getOwnerRecord()->quiz()->firstOrCreate([], ['pass_percent' => 60]);

                        return [
                            ...$data,
                            'quiz_id' => $quiz->id,
                            'order' => (int) $quiz->questions()->max('order') + 1,
                        ];
                    }),
            ])
            ->actions([
                Tables\Actions\EditAction::make()->modalWidth('2xl'),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    /** Answers in the language shown in the table's language switcher. */
    private function answersOf(Question $record): array
    {
        return array_values((array) $record->getTranslation('options', $this->activeLocale ?? app()->getLocale()));
    }
}
