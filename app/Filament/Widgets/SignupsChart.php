<?php

namespace App\Filament\Widgets;

use App\Models\User;
use Filament\Widgets\ChartWidget;

class SignupsChart extends ChartWidget
{
    /** Member numbers and names are for admins; editors only see content tools. */
    public static function canView(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    protected static ?string $heading = 'New sign-ups — last 30 days';

    protected static ?int $sort = 2;

    protected static ?string $pollingInterval = null;

    protected static ?string $maxHeight = '260px';

    protected function getData(): array
    {
        $days = collect(range(29, 0))->map(fn (int $daysAgo) => today()->subDays($daysAgo));

        $counts = User::whereNotIn('role', User::STAFF_ROLES)
            ->where('created_at', '>=', $days->first())
            ->get(['created_at'])
            ->countBy(fn (User $user) => $user->created_at->toDateString());

        return [
            'datasets' => [[
                'label' => 'Sign-ups',
                'data' => $days->map(fn ($day) => $counts[$day->toDateString()] ?? 0)->all(),
                'borderColor' => '#10B981',
                'backgroundColor' => 'rgba(16, 185, 129, 0.15)',
                'fill' => true,
                'tension' => 0.3,
            ]],
            'labels' => $days->map(fn ($day) => $day->format('M j'))->all(),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => ['legend' => ['display' => false]],
            'scales' => ['y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]],
        ];
    }
}
