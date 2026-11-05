<?php

namespace App\Filament\Resources\LessonResource\RelationManagers;

use App\Filament\ContentBlocks;
use App\Filament\ImageUpload;
use App\Filament\MediaUpload;
use App\Models\Question;
use App\Models\Quiz;
use App\Support\QuestionParser;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\Concerns\Translatable;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;

/**
 * "Quiz questions" tab on the lesson editor. Pick a question type and only
 * its fields show: multiple choice, true/false, pick the picture, put in
 * order, or match pairs — each can add a recording ("listen and choose").
 * Or paste many questions at once as plain text (see QuestionParser).
 *
 * Each type keeps its answers in its own form field (options, pictures,
 * steps, pairs); toRecord()/fromRecord() map them to the stored shape
 * described on the Question model.
 */
class QuestionsRelationManager extends RelationManager
{
    use Translatable;

    protected static string $relationship = 'questions';

    protected static ?string $title = 'Quiz questions';

    protected static ?string $icon = 'heroicon-o-question-mark-circle';

    private const TYPE_ICONS = [
        'choice' => 'heroicon-m-list-bullet',
        'true_false' => 'heroicon-m-check-circle',
        'image_choice' => 'heroicon-m-photo',
        'order' => 'heroicon-m-arrows-up-down',
        'match' => 'heroicon-m-link',
    ];

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        return (string) $ownerRecord->questions()->count();
    }

    public function form(Form $form): Form
    {
        $is = fn (string ...$types) => fn (Get $get) => in_array($get('type') ?? 'choice', $types, true);

        return $form
            ->columns(1)
            ->schema([
                Forms\Components\ToggleButtons::make('type')
                    ->label('Question type')
                    ->options(Question::TYPES)
                    ->icons(self::TYPE_ICONS)
                    ->default('choice')
                    ->inline()
                    ->live()
                    ->required(),

                Forms\Components\Textarea::make('question')
                    ->label('Question')
                    ->placeholder(fn (Get $get) => match ($get('type')) {
                        'true_false' => 'e.g. Sleeping lying down breaks wudu.',
                        'image_choice' => 'e.g. Which picture shows sujood?',
                        'order' => 'e.g. Put the steps of wudu in order.',
                        'match' => 'e.g. Match each word to its meaning.',
                        default => 'e.g. How many times do you wash your face in wudu?',
                    })
                    ->required()
                    ->rows(2)
                    ->autosize()
                    ->maxLength(500),

                // Multiple choice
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
                    ->required()
                    ->visible($is('choice')),

                // Pick the picture
                Forms\Components\Repeater::make('pictures')
                    ->label('Pictures to choose from')
                    ->helperText('2–6 pictures. A label is optional — leave it empty when the picture should speak for itself.')
                    ->schema([
                        ImageUpload::make('image', 'questions', 800)->hiddenLabel()->required(),
                        Forms\Components\TextInput::make('label')->placeholder('Label (optional)')->maxLength(100),
                    ])
                    ->grid(['default' => 2, 'md' => 3])
                    ->minItems(2)
                    ->maxItems(6)
                    ->defaultItems(2)
                    ->reorderable(false)
                    ->addActionLabel('Add picture')
                    ->live(onBlur: true)
                    ->required()
                    ->visible($is('image_choice')),

                Forms\Components\Radio::make('correct_index')
                    ->label(fn (Get $get) => $get('type') === 'true_false' ? 'Is it true or false?' : 'Which answer is correct?')
                    ->options(fn (Get $get): array => match ($get('type')) {
                        'true_false' => [0 => 'True', 1 => 'False'],
                        'image_choice' => collect($get('pictures') ?? [])->values()
                            ->mapWithKeys(fn ($row, int $i) => [$i => 'Picture '.($i + 1).(filled($row['label'] ?? null) ? ' — '.$row['label'] : '')])
                            ->all(),
                        default => ContentBlocks::answerOptions($get('options')),
                    })
                    ->inline(fn (Get $get) => $get('type') === 'true_false')
                    ->required()
                    ->visible($is('choice', 'true_false', 'image_choice'))
                    ->validationMessages(['required' => 'Choose the correct answer.']),

                // Put in order
                Forms\Components\Repeater::make('steps')
                    ->label('Items, in the correct order')
                    ->helperText('Learners get them mixed up and put them back in this order.')
                    ->simple(Forms\Components\TextInput::make('item')->placeholder('Item')->required()->maxLength(150))
                    ->minItems(3)
                    ->maxItems(8)
                    ->defaultItems(3)
                    ->reorderableWithButtons()
                    ->addActionLabel('Add item')
                    ->required()
                    ->visible($is('order')),

                // Match pairs
                Forms\Components\Repeater::make('pairs')
                    ->label('Pairs')
                    ->helperText('Learners tap a word on the left, then its match on the right.')
                    ->schema([
                        Forms\Components\TextInput::make('left')->hiddenLabel()->placeholder('e.g. Salah')->required()->maxLength(100),
                        Forms\Components\TextInput::make('right')->hiddenLabel()->placeholder('e.g. Prayer')->required()->maxLength(100),
                    ])
                    ->columns(2)
                    ->minItems(2)
                    ->maxItems(6)
                    ->defaultItems(3)
                    ->reorderable(false)
                    ->addActionLabel('Add pair')
                    ->required()
                    ->visible($is('match')),

                Forms\Components\Textarea::make('explanation')
                    ->label('Explanation')
                    ->helperText('Shown after they answer — say why the correct answer is right.')
                    ->rows(2)
                    ->autosize()
                    ->maxLength(1000),

                Forms\Components\Section::make('Extras (optional)')
                    ->description('A recording to listen to, a picture or a quote shown with the question.')
                    ->collapsed()
                    ->columns(2)
                    ->schema([
                        MediaUpload::audio('audio', 'questions')
                            ->label('Recording to listen to first ("listen and choose")')
                            ->columnSpanFull(),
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
            ->emptyStateDescription('Add a few questions to check what people learned — or paste a whole list at once. People can retry as often as they like.')
            ->emptyStateIcon('heroicon-o-question-mark-circle')
            ->columns([
                Tables\Columns\TextColumn::make('order')->label('#')->width('3rem'),
                Tables\Columns\TextColumn::make('type')
                    ->badge()
                    ->color('gray')
                    ->icon(fn (?string $state) => self::TYPE_ICONS[$state ?? 'choice'] ?? null)
                    ->formatStateUsing(fn (?string $state) => Question::TYPES[$state ?? 'choice'] ?? $state),
                Tables\Columns\TextColumn::make('question')->wrap()->limit(90),
                Tables\Columns\TextColumn::make('correct_answer')
                    ->label('Correct answer')
                    ->state(fn (Question $record) => $this->correctAnswerOf($record))
                    ->color('success')
                    ->icon('heroicon-m-check-circle')
                    ->wrap(),
            ])
            ->headerActions([
                Tables\Actions\LocaleSwitcher::make(),
                $this->pasteAction(),
                Tables\Actions\CreateAction::make()
                    ->label('Add question')
                    ->modalHeading('Add question')
                    ->modalWidth('3xl')
                    ->createAnother(true)
                    ->mutateFormDataUsing(function (array $data): array {
                        $quiz = $this->quiz();

                        return [
                            ...self::toRecord($data),
                            'quiz_id' => $quiz->id,
                            'order' => (int) $quiz->questions()->max('order') + 1,
                        ];
                    }),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->modalWidth('3xl')
                    ->mutateRecordDataUsing(fn (array $data) => self::fromRecord($data))
                    ->mutateFormDataUsing(fn (array $data) => self::toRecord($data)),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    private function pasteAction(): Tables\Actions\Action
    {
        return Tables\Actions\Action::make('paste')
            ->label('Paste questions')
            ->icon('heroicon-o-clipboard-document-list')
            ->color('gray')
            ->modalHeading('Paste questions')
            ->modalDescription('Write the questions anywhere — Word, Telegram, notes — and paste them here. Leave an empty line between questions.')
            ->modalWidth('4xl')
            ->modalSubmitActionLabel('Add these questions')
            ->form([
                Forms\Components\Grid::make(['default' => 1, 'lg' => 2])->schema([
                    Forms\Components\Textarea::make('text')
                        ->hiddenLabel()
                        ->rows(16)
                        ->required()
                        ->live(debounce: 600)
                        ->placeholder("How many times do you wash your face in wudu?\nA) Once\nB) Three times\nANSWER: B\nWHY: The Prophet ﷺ washed three times."),
                    Forms\Components\Placeholder::make('preview')
                        ->label('What will be added')
                        ->content(fn (Get $get) => self::pastePreview((string) $get('text'))),
                ]),
                Forms\Components\Section::make('How to write them')
                    ->collapsed()
                    ->compact()
                    ->schema([
                        Forms\Components\Placeholder::make('help')->hiddenLabel()->content(new HtmlString(
                            '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;font-size:13px;">'
                            .self::example('Multiple choice', "Question?\nA) First answer\nB) Second answer\nANSWER: B\nWHY: optional explanation")
                            .self::example('True or false', "A statement.\nANSWER: TRUE")
                            .self::example('Put in order', "ORDER: Put the steps in order\n- First\n- Second\n- Third")
                            .self::example('Match pairs', "MATCH: Match the words\nSalah = Prayer\nSawm = Fasting")
                            .'</div><p style="margin-top:8px;font-size:13px;">Amharic works too: መልስ: · ማብራሪያ: · ቅደም ተከተል: · አዛምድ: · እውነት / ሐሰት</p>'
                        )),
                    ]),
            ])
            ->action(function (array $data, Tables\Actions\Action $action) {
                $parsed = QuestionParser::parse($data['text']);

                if ($parsed['errors'] !== []) {
                    Notification::make()->title('Fix these first')->body(implode("\n", $parsed['errors']))->danger()->persistent()->send();
                    $action->halt();
                }

                $quiz = $this->quiz();
                $order = (int) $quiz->questions()->max('order');
                $locale = $this->activeLocale ?? config('cms.default_locale');

                foreach ($parsed['questions'] as $q) {
                    $quiz->questions()->create([
                        'type' => $q['type'],
                        'question' => [$locale => $q['question']],
                        'options' => [$locale => $q['options']],
                        'correct_index' => $q['correct_index'],
                        'explanation' => [$locale => $q['explanation']],
                        'points' => 5,
                        'order' => ++$order,
                    ]);
                }

                Notification::make()->title(count($parsed['questions']).' questions added')->success()->send();
            });
    }

    private static function pastePreview(string $text): HtmlString
    {
        if (trim($text) === '') {
            return new HtmlString('<p style="font-size:13px;opacity:.7;">Paste on the left and each question appears here, so you can check it before adding.</p>');
        }

        $parsed = QuestionParser::parse($text);
        $html = '';

        foreach ($parsed['questions'] as $i => $q) {
            $answers = match ($q['type']) {
                'true_false' => $q['correct_index'] === 0 ? '✓ True' : '✓ False',
                'order' => implode(' → ', $q['options']),
                'match' => implode(' · ', array_map(fn ($p) => $p[0].' = '.$p[1], $q['options'])),
                default => implode(' · ', array_map(fn ($o, $j) => ($j === $q['correct_index'] ? '✓ ' : '').$o, $q['options'], array_keys($q['options']))),
            };
            $html .= '<li style="padding:8px 0;border-bottom:1px solid rgba(128,128,128,.2);">'
                .'<div style="font-size:11px;font-weight:700;text-transform:uppercase;opacity:.6;">'.($i + 1).' · '.e(Question::TYPES[$q['type']]).'</div>'
                .'<div style="font-weight:600;">'.e($q['question']).'</div>'
                .'<div style="font-size:13px;opacity:.8;">'.e($answers).'</div></li>';
        }

        foreach ($parsed['errors'] as $error) {
            $html .= '<li style="padding:8px 0;color:rgb(var(--danger-600));font-size:13px;">⚠ '.e($error).'</li>';
        }

        return new HtmlString('<ul style="max-height:380px;overflow:auto;">'.$html.'</ul>');
    }

    private static function example(string $title, string $text): string
    {
        return '<div><b>'.e($title).'</b><pre style="margin-top:4px;padding:8px;border-radius:8px;background:rgba(128,128,128,.12);white-space:pre-wrap;font-size:12px;">'.e($text).'</pre></div>';
    }

    /** Form fields → stored shape (see the Question model). */
    public static function toRecord(array $data): array
    {
        $type = $data['type'] ?? 'choice';
        $first = fn ($value) => is_array($value) ? collect($value)->first(fn ($v) => is_string($v)) : $value;

        [$options, $images, $correct] = match ($type) {
            'true_false' => [[], null, (int) ($data['correct_index'] ?? 0)],
            'image_choice' => [
                collect($data['pictures'] ?? [])->values()->map(fn ($p) => (string) ($p['label'] ?? ''))->all(),
                collect($data['pictures'] ?? [])->values()->map(fn ($p) => $first($p['image'] ?? null))->all(),
                (int) ($data['correct_index'] ?? 0),
            ],
            'order' => [array_values($data['steps'] ?? []), null, 0],
            'match' => [collect($data['pairs'] ?? [])->values()->map(fn ($p) => [$p['left'], $p['right']])->all(), null, 0],
            default => [array_values($data['options'] ?? []), null, (int) ($data['correct_index'] ?? 0)],
        };

        unset($data['pictures'], $data['steps'], $data['pairs']);

        return [...$data, 'type' => $type, 'options' => $options, 'option_images' => $images, 'correct_index' => $correct];
    }

    /** Stored shape → the type's own form fields. */
    public static function fromRecord(array $data): array
    {
        $options = array_values((array) ($data['options'] ?? []));

        return match ($data['type'] ?? 'choice') {
            'image_choice' => [...$data, 'pictures' => collect($data['option_images'] ?? [])->values()
                ->map(fn ($path, $i) => ['image' => $path, 'label' => $options[$i] ?? ''])->all()],
            'order' => [...$data, 'steps' => $options],
            'match' => [...$data, 'pairs' => array_map(fn ($p) => ['left' => $p[0] ?? '', 'right' => $p[1] ?? ''], $options)],
            default => $data,
        };
    }

    private function quiz(): Quiz
    {
        // Questions hang off the lesson's quiz (created with the lesson).
        return $this->getOwnerRecord()->quiz()->firstOrCreate([], ['pass_percent' => 60]);
    }

    /** The right answer, in the language shown in the table's language switcher. */
    private function correctAnswerOf(Question $record): string
    {
        $options = array_values((array) $record->getTranslation('options', $this->activeLocale ?? app()->getLocale()));

        return match ($record->type) {
            'true_false' => $record->correct_index === 0 ? 'True' : 'False',
            'image_choice' => 'Picture '.($record->correct_index + 1).(filled($options[$record->correct_index] ?? null) ? ' — '.$options[$record->correct_index] : ''),
            'order' => implode(' → ', $options),
            'match' => implode(' · ', array_map(fn ($p) => ($p[0] ?? '').' = '.($p[1] ?? ''), $options)),
            default => $options[$record->correct_index] ?? '—',
        };
    }
}
