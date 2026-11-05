<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\CourseBuilder;
use App\Filament\Resources\LessonResource;
use App\Models\Lesson;
use App\Support\LessonHealth;
use Filament\Widgets\Widget;

/**
 * The dashboard's writing to-do list (for admins and editors): lessons
 * that still miss content, a quiz or a translation, drafts first.
 */
class LessonsToFinish extends Widget
{
    protected static ?int $sort = 6; // last for admins; first and only for editors

    protected int|string|array $columnSpan = 'full';

    protected static string $view = 'filament.widgets.lessons-to-finish';

    public const LIMIT = 8;

    protected function getViewData(): array
    {
        $todo = Lesson::query()
            ->with('level.path')
            ->withCount('questions')
            ->orderBy('is_published')
            ->orderByDesc('updated_at')
            ->get()
            ->map(fn (Lesson $lesson) => ['lesson' => $lesson, 'health' => LessonHealth::check($lesson)])
            ->filter(fn (array $row) => $row['health']['issues'] !== []);

        return [
            'rows' => $todo->take(self::LIMIT),
            'total' => $todo->count(),
            'builderUrl' => CourseBuilder::getUrl(),
            'editUrl' => fn (Lesson $lesson) => LessonResource::getUrl('edit', ['record' => $lesson]),
        ];
    }
}
