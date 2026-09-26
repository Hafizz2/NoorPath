<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\CommunityPostResource;
use App\Filament\Resources\LessonResource;
use App\Models\CommunityPost;
use App\Models\Lesson;
use App\Models\User;
use App\Models\UserLessonProgress;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Carbon;

class StatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected static ?string $pollingInterval = null;

    protected function getStats(): array
    {
        $learners = User::where('role', '!=', 'admin');

        $signupsLast7 = collect(range(6, 0))
            ->map(fn (int $daysAgo) => (clone $learners)->whereDate('created_at', today()->subDays($daysAgo))->count())
            ->all();

        $pending = CommunityPost::where('status', 'pending')->count();
        $withoutQuiz = Lesson::where('is_published', true)->doesntHave('questions')->count();

        return [
            Stat::make('Users', number_format((clone $learners)->count()))
                ->description('+'.array_sum($signupsLast7).' in the last 7 days')
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->chart($signupsLast7)
                ->color('success'),

            Stat::make('Active today', number_format((clone $learners)->whereDate('last_activity_date', today())->count()))
                ->description('Did a lesson or a daily task today')
                ->descriptionIcon('heroicon-m-bolt'),

            Stat::make('Lessons completed', number_format(UserLessonProgress::whereNotNull('completed_at')->where('completed_at', '>=', Carbon::now()->startOfWeek())->count()))
                ->description('This week')
                ->descriptionIcon('heroicon-m-academic-cap'),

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
