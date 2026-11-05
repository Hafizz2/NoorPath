<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\CommunityPostResource;
use App\Filament\Resources\LessonResource;
use App\Filament\Resources\UserResource;
use App\Models\CommunityPost;
use App\Models\Lesson;
use App\Models\User;
use App\Models\UserChecklistLog;
use App\Models\UserLessonProgress;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Carbon;

/**
 * The dashboard's headline numbers: who's joining, who's learning, and
 * what needs the team's attention. Two rows of four.
 */
class StatsOverview extends StatsOverviewWidget
{
    /** Member numbers and names are for admins; editors only see content tools. */
    public static function canView(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    protected static ?int $sort = 1;

    protected static ?string $pollingInterval = null;

    protected function getColumns(): int
    {
        return 4;
    }

    protected function getStats(): array
    {
        $learners = fn () => User::whereNotIn('role', User::STAFF_ROLES);
        $lastWeek = collect(range(6, 0))->map(fn (int $daysAgo) => today()->subDays($daysAgo));

        $signups = $lastWeek->map(fn (Carbon $day) => $learners()->whereDate('created_at', $day)->count());
        $completions = $lastWeek->map(fn (Carbon $day) => UserLessonProgress::whereDate('completed_at', $day)->count());

        $newToday = $signups->last();
        $newYesterday = $signups->get(5);
        $activeToday = $learners()->whereDate('last_activity_date', today())->count();
        $activeWeek = $learners()->whereDate('last_activity_date', '>=', today()->subDays(6))->count();

        $quizzes = UserLessonProgress::whereNotNull('quiz_score_percent')->where('updated_at', '>=', now()->subDays(30));
        $quizCount = (clone $quizzes)->count();
        $passRate = $quizCount ? (int) round((clone $quizzes)->where('quiz_passed', true)->count() / $quizCount * 100) : null;

        $tasksToday = UserChecklistLog::whereDate('log_date', today())->count();
        $pending = CommunityPost::where('status', 'pending')->count();
        $withoutQuiz = Lesson::where('is_published', true)->doesntHave('questions')->count();

        return [
            Stat::make('Learners', number_format($learners()->count()))
                ->description('+'.$signups->sum().' in the last 7 days')
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->chart($signups->all())
                ->color('success')
                ->url(UserResource::getUrl('index')),

            Stat::make('New today', $newToday)
                ->description($newYesterday.' yesterday')
                ->descriptionIcon($newToday >= $newYesterday ? 'heroicon-m-arrow-up' : 'heroicon-m-arrow-down')
                ->color($newToday > 0 ? 'success' : 'gray'),

            Stat::make('Active today', number_format($activeToday))
                ->description(number_format($activeWeek).' active this week')
                ->descriptionIcon('heroicon-m-bolt'),

            Stat::make('Lessons completed', number_format(UserLessonProgress::whereNotNull('completed_at')->where('completed_at', '>=', now()->startOfWeek())->count()))
                ->description('This week')
                ->descriptionIcon('heroicon-m-academic-cap')
                ->chart($completions->all())
                ->color('info'),

            Stat::make('Quiz pass rate', $passRate === null ? '—' : $passRate.'%')
                ->description($quizCount ? number_format($quizCount).' quizzes in the last 30 days' : 'No quizzes taken yet')
                ->descriptionIcon('heroicon-m-check-badge')
                ->color($passRate === null ? 'gray' : ($passRate >= 70 ? 'success' : 'warning')),

            Stat::make('Daily tasks done', number_format($tasksToday))
                ->description('Ticked off today')
                ->descriptionIcon('heroicon-m-check-circle'),

            Stat::make('Posts to review', $pending)
                ->description($pending ? 'Waiting for approval — open' : 'All caught up')
                ->descriptionIcon($pending ? 'heroicon-m-arrow-right' : 'heroicon-m-check')
                ->color($pending ? 'warning' : 'gray')
                ->url(CommunityPostResource::getUrl('index', ['tableFilters[status][value]' => 'pending'])),

            Stat::make('Lessons without a quiz', $withoutQuiz)
                ->description($withoutQuiz ? 'Add questions — open' : 'Every lesson has a quiz')
                ->descriptionIcon($withoutQuiz ? 'heroicon-m-arrow-right' : 'heroicon-m-check')
                ->color($withoutQuiz ? 'warning' : 'gray')
                ->url(LessonResource::getUrl('index', ['tableFilters[no_questions][isActive]' => true])),
        ];
    }
}
