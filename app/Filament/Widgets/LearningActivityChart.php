<?php

namespace App\Filament\Widgets;

use App\Models\UserLessonProgress;
use Filament\Widgets\ChartWidget;

/** Lessons finished and quizzes passed per day — is the app being used? */
class LearningActivityChart extends ChartWidget
{
    public static function canView(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    protected static ?string $heading = 'Learning — last 30 days';

    protected static ?int $sort = 2;

    protected static ?string $pollingInterval = null;

    protected static ?string $maxHeight = '260px';

    protected function getData(): array
    {
        $days = collect(range(29, 0))->map(fn (int $daysAgo) => today()->subDays($daysAgo));

        $progress = UserLessonProgress::query()
            ->where('updated_at', '>=', $days->first())
            ->get(['completed_at', 'quiz_passed', 'updated_at']);

        $completed = $progress->filter(fn ($p) => $p->completed_at?->gte($days->first()))
            ->countBy(fn ($p) => $p->completed_at->toDateString());
        $passed = $progress->where('quiz_passed', true)
            ->countBy(fn ($p) => $p->updated_at->toDateString());

        return [
            'datasets' => [
                [
                    'label' => 'Lessons completed',
                    'data' => $days->map(fn ($day) => $completed[$day->toDateString()] ?? 0)->all(),
                    'backgroundColor' => 'rgba(59, 130, 246, 0.7)',
                    'borderRadius' => 4,
                ],
                [
                    'label' => 'Quizzes passed',
                    'data' => $days->map(fn ($day) => $passed[$day->toDateString()] ?? 0)->all(),
                    'backgroundColor' => 'rgba(245, 158, 11, 0.7)',
                    'borderRadius' => 4,
                ],
            ],
            'labels' => $days->map(fn ($day) => $day->format('M j'))->all(),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => ['legend' => ['position' => 'bottom']],
            'scales' => ['y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]],
        ];
    }
}
