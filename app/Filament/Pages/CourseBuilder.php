<?php

namespace App\Filament\Pages;

use App\Filament\AdminFields;
use App\Filament\Resources\LessonResource;
use App\Filament\Resources\PathResource;
use App\Models\Lesson;
use App\Models\Level;
use App\Models\Path;
use App\Support\LessonHealth;
use App\Support\LessonTemplates;
use App\Support\Slug;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;

/**
 * The whole course on one screen — Journey ▸ Level ▸ Lesson — the way
 * course platforms lay out a curriculum: drag to reorder (even into another
 * level), add a lesson right where it belongs, and see at a glance what
 * each lesson still needs. Technical details (URL names, positions) are
 * handled here so authors never type them.
 */
class CourseBuilder extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-squares-2x2';

    protected static ?string $navigationGroup = 'Content';

    protected static ?int $navigationSort = 0;

    protected static ?string $title = 'Course Builder';

    protected static string $view = 'filament.pages.course-builder';

    #[Url(as: 'journey')]
    public ?int $pathId = null;

    public function mount(): void
    {
        if (! $this->pathId || ! Path::whereKey($this->pathId)->exists()) {
            $this->pathId = Path::query()->orderBy('order')->orderBy('id')->value('id');
        }
    }

    public function getSubheading(): ?string
    {
        return 'Your whole course on one page. Drag the ⠿ handle to reorder lessons and levels — you can drop a lesson into another level too.';
    }

    protected function getViewData(): array
    {
        $paths = Path::query()->orderBy('order')->orderBy('id')->get();
        $path = $paths->firstWhere('id', $this->pathId);

        $levels = $path
            ? $path->levels()->with(['lessons' => fn ($q) => $q->withCount('questions')])->get()
            : collect();

        $health = [];
        $number = 0;
        foreach ($levels as $level) {
            foreach ($level->lessons as $lesson) {
                $health[$lesson->id] = LessonHealth::check($lesson) + ['number' => ++$number];
            }
        }

        $lessons = collect($health);

        return [
            'paths' => $paths,
            'path' => $path,
            'levels' => $levels,
            'health' => $health,
            'locales' => config('cms.locales'),
            'isAdmin' => (bool) auth()->user()?->isAdmin(),
            'summary' => [
                'lessons' => $lessons->count(),
                'ready' => $lessons->where('ready', true)->count(),
                'noQuiz' => $lessons->where('questions', 0)->count(),
            ],
        ];
    }

    /** A title in the main language, or any language it was written in. */
    public function titleOf(Model $record): string
    {
        $title = $record->getTranslation('title', config('cms.default_locale'), false);

        return filled($title) ? $title : (collect($record->getTranslations('title'))->first(fn ($t) => filled($t)) ?? 'Untitled');
    }

    // ── Drag and drop ────────────────────────────────────────────────────

    /** @param  array<int|string, array<int|string>>  $lists  level id => lesson ids, top to bottom */
    public function saveLessonOrder(array $lists): void
    {
        $levelIds = Level::where('path_id', $this->pathId)->pluck('id')->all();

        DB::transaction(function () use ($lists, $levelIds) {
            foreach ($lists as $levelId => $lessonIds) {
                if (! in_array((int) $levelId, $levelIds, true)) {
                    continue;
                }
                foreach (array_values($lessonIds) as $i => $lessonId) {
                    Lesson::whereKey((int) $lessonId)
                        ->whereIn('level_id', $levelIds)
                        ->update(['level_id' => (int) $levelId, 'order' => $i + 1]);
                }
            }
        });

        Notification::make()->title('Order saved')->success()->send();
    }

    /** @param  array<int|string>  $levelIds  top to bottom */
    public function saveLevelOrder(array $levelIds): void
    {
        foreach (array_values($levelIds) as $i => $levelId) {
            Level::whereKey((int) $levelId)->where('path_id', $this->pathId)->update(['order' => $i + 1]);
        }

        Notification::make()->title('Order saved')->success()->send();
    }

    // ── Journey ──────────────────────────────────────────────────────────

    protected function getHeaderActions(): array
    {
        return [
            Action::make('journeySettings')
                ->label('Journey settings')
                ->icon('heroicon-o-cog-6-tooth')
                ->color('gray')
                ->visible(fn () => $this->pathId !== null)
                ->url(fn () => PathResource::getUrl('edit', ['record' => $this->pathId])),

            Action::make('newJourney')
                ->label('New journey')
                ->icon('heroicon-o-plus')
                ->modalHeading('New journey')
                ->modalDescription('A journey is a chapter of the course, like "Prayer" or "Fasting". It starts as a draft.')
                ->modalWidth('lg')
                ->form(PathResource::basicFields())
                ->action(function (array $data) {
                    $path = Path::create([
                        'title' => [config('cms.default_locale') => $data['title']],
                        'description' => [config('cms.default_locale') => $data['description'] ?? null],
                        'icon' => $data['icon'],
                        'color' => $data['color'] ?? 'sky',
                        'slug' => Slug::unique($data['title'], 'journey', Path::query()),
                        'order' => (int) Path::max('order') + 1,
                        'is_published' => false,
                    ]);

                    $this->pathId = $path->id;
                }),
        ];
    }

    public function togglePathPublishedAction(): Action
    {
        return Action::make('togglePathPublished')
            ->label(fn () => Path::find($this->pathId)?->is_published ? 'Unpublish journey' : 'Publish journey')
            ->icon(fn () => Path::find($this->pathId)?->is_published ? 'heroicon-m-eye-slash' : 'heroicon-m-eye')
            ->color(fn () => Path::find($this->pathId)?->is_published ? 'gray' : 'success')
            ->size('sm')
            ->visible(fn () => auth()->user()?->isAdmin())
            ->requiresConfirmation()
            ->modalDescription(fn () => Path::find($this->pathId)?->is_published
                ? 'Learners will no longer see this journey.'
                : 'Learners will see this journey and its published lessons.')
            ->action(function () {
                $path = Path::findOrFail($this->pathId);
                $path->update(['is_published' => ! $path->is_published]);
            });
    }

    // ── Levels ───────────────────────────────────────────────────────────

    public function addLevelAction(): Action
    {
        return Action::make('addLevel')
            ->label('Add a level')
            ->icon('heroicon-m-plus')
            ->outlined()
            ->modalHeading('Add a level')
            ->modalDescription('A level groups a few lessons, like a unit in a textbook.')
            ->modalWidth('md')
            ->form([
                Forms\Components\TextInput::make('title')->label('Level name')->required()->maxLength(255)->autofocus(),
            ])
            ->action(function (array $data) {
                Level::create([
                    'path_id' => $this->pathId,
                    'title' => [config('cms.default_locale') => $data['title']],
                    'slug' => Slug::unique($data['title'], 'level', Level::where('path_id', $this->pathId)),
                    'order' => (int) Level::where('path_id', $this->pathId)->max('order') + 1,
                    'is_published' => (bool) auth()->user()?->isAdmin(),
                ]);
            });
    }

    public function editLevelAction(): Action
    {
        return Action::make('editLevel')
            ->label('Rename')
            ->icon('heroicon-m-pencil')
            ->iconButton()
            ->tooltip('Rename level')
            ->color('gray')
            ->modalHeading('Edit level')
            ->modalWidth('md')
            ->fillForm(function (array $arguments) {
                $level = Level::findOrFail($arguments['level']);

                return ['title' => $this->titleOf($level), 'is_published' => $level->is_published];
            })
            ->form([
                Forms\Components\TextInput::make('title')->label('Level name')->required()->maxLength(255),
                AdminFields::published('Published'),
            ])
            ->action(function (array $arguments, array $data) {
                $level = Level::where('path_id', $this->pathId)->findOrFail($arguments['level']);
                $level->setTranslation('title', config('cms.default_locale'), $data['title']);
                if (array_key_exists('is_published', $data)) {
                    $level->is_published = $data['is_published'];
                }
                $level->save();
            });
    }

    public function deleteLevelAction(): Action
    {
        return Action::make('deleteLevel')
            ->label('Delete')
            ->icon('heroicon-m-trash')
            ->iconButton()
            ->tooltip('Delete level')
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading('Delete this level?')
            ->modalDescription('Only empty levels can be deleted — move or delete its lessons first.')
            ->action(function (array $arguments) {
                $level = Level::where('path_id', $this->pathId)->withCount('lessons')->findOrFail($arguments['level']);

                if ($level->lessons_count > 0) {
                    Notification::make()->title('This level still has lessons')->body('Move or delete them first.')->warning()->send();

                    return;
                }

                $level->delete();
            });
    }

    // ── Lessons ──────────────────────────────────────────────────────────

    public function addLessonAction(): Action
    {
        return Action::make('addLesson')
            ->label('Add lesson')
            ->icon('heroicon-m-plus')
            ->link()
            ->modalHeading('New lesson')
            ->modalWidth('xl')
            ->modalSubmitActionLabel('Create and start writing')
            ->form([
                Forms\Components\TextInput::make('title')
                    ->label('Lesson title')
                    ->required()
                    ->maxLength(255)
                    ->autofocus(),
                Forms\Components\Radio::make('template')
                    ->label('Start from')
                    ->options(collect(LessonTemplates::options())->map(fn ($t) => $t['label'])->all())
                    ->descriptions(collect(LessonTemplates::options())->map(fn ($t) => $t['description'])->all())
                    ->default('blank')
                    ->required(),
            ])
            ->action(function (array $arguments, array $data) {
                $level = Level::where('path_id', $this->pathId)->findOrFail($arguments['level']);
                $locale = config('cms.default_locale');

                $lesson = Lesson::create([
                    'level_id' => $level->id,
                    'title' => [$locale => $data['title']],
                    'content' => [$locale => LessonTemplates::content($data['template'])],
                    'slug' => Slug::unique($data['title'], 'lesson', Lesson::where('level_id', $level->id)),
                    'order' => (int) $level->lessons()->max('order') + 1,
                    'points' => 10,
                    'is_published' => false,
                ]);

                $this->redirect(LessonResource::getUrl('edit', ['record' => $lesson]));
            });
    }

    public function duplicateLessonAction(): Action
    {
        return Action::make('duplicateLesson')
            ->label('Duplicate')
            ->icon('heroicon-m-document-duplicate')
            ->iconButton()
            ->tooltip('Duplicate (with its quiz)')
            ->color('gray')
            ->action(function (array $arguments) {
                $original = $this->lessonInJourney($arguments['lesson'])->load('quiz.questions');

                DB::transaction(function () use ($original) {
                    Lesson::where('level_id', $original->level_id)->where('order', '>', $original->order)->increment('order');

                    // replicate() would carry the original's loaded quiz along; start clean.
                    $copy = $original->replicate()->setRelations([]);
                    $copy->title = collect($original->getTranslations('title'))->map(fn ($t) => $t.' (copy)')->all();
                    $copy->slug = Slug::unique($original->slug, 'lesson', Lesson::where('level_id', $original->level_id));
                    $copy->order = $original->order + 1;
                    $copy->is_published = false;
                    $copy->save(); // creates an empty quiz

                    if ($original->quiz) {
                        $quiz = $copy->quiz()->firstOrCreate([]);
                        $quiz->update(['pass_percent' => $original->quiz->pass_percent]);
                        foreach ($original->quiz->questions as $question) {
                            $question->replicate()->fill(['quiz_id' => $quiz->id])->save();
                        }
                    }
                });

                Notification::make()->title('Lesson duplicated')->body('The copy is a draft, right below the original.')->success()->send();
            });
    }

    public function moveLessonAction(): Action
    {
        return Action::make('moveLesson')
            ->label('Move')
            ->icon('heroicon-m-arrows-right-left')
            ->iconButton()
            ->tooltip('Move to another level or journey')
            ->color('gray')
            ->modalHeading('Move lesson')
            ->modalWidth('md')
            ->form([
                Forms\Components\Select::make('level_id')
                    ->label('Move to')
                    ->options(fn () => Level::query()->with('path')->get()
                        ->sortBy(fn (Level $l) => sprintf('%05d-%05d', $l->path->order, $l->order))
                        ->groupBy(fn (Level $l) => $this->titleOf($l->path))
                        ->map(fn ($levels) => $levels->mapWithKeys(fn (Level $l) => [$l->id => $this->titleOf($l)]))
                        ->toArray())
                    ->searchable()
                    ->required(),
            ])
            ->action(function (array $arguments, array $data) {
                $lesson = $this->lessonInJourney($arguments['lesson']);
                $target = Level::findOrFail($data['level_id']);

                $lesson->update([
                    'level_id' => $target->id,
                    'order' => (int) $target->lessons()->max('order') + 1,
                    'slug' => Slug::unique($lesson->slug, 'lesson', Lesson::where('level_id', $target->id), $lesson->id),
                ]);

                Notification::make()->title('Lesson moved')->success()->send();
            });
    }

    public function toggleLessonPublishedAction(): Action
    {
        return Action::make('toggleLessonPublished')
            ->iconButton()
            ->icon(fn (array $arguments) => Lesson::find($arguments['lesson'] ?? null)?->is_published ? 'heroicon-m-eye-slash' : 'heroicon-m-eye')
            ->tooltip(fn (array $arguments) => Lesson::find($arguments['lesson'] ?? null)?->is_published ? 'Unpublish' : 'Publish')
            ->color(fn (array $arguments) => Lesson::find($arguments['lesson'] ?? null)?->is_published ? 'gray' : 'success')
            ->visible(fn () => auth()->user()?->isAdmin())
            ->action(function (array $arguments) {
                $lesson = $this->lessonInJourney($arguments['lesson']);
                $lesson->update(['is_published' => ! $lesson->is_published]);

                Notification::make()
                    ->title($lesson->is_published ? 'Published — learners can see it now' : 'Unpublished — back to draft')
                    ->success()
                    ->send();
            });
    }

    public function deleteLessonAction(): Action
    {
        return Action::make('deleteLesson')
            ->iconButton()
            ->icon('heroicon-m-trash')
            ->tooltip('Delete')
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading('Delete this lesson?')
            ->modalDescription('Its quiz and everyone\'s progress on it are deleted too. This can\'t be undone.')
            ->action(fn (array $arguments) => $this->lessonInJourney($arguments['lesson'])->delete());
    }

    private function lessonInJourney(int|string $id): Lesson
    {
        return Lesson::query()
            ->whereHas('level', fn ($q) => $q->where('path_id', $this->pathId))
            ->findOrFail($id);
    }
}
