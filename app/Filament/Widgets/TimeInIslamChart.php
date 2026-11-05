<?php

namespace App\Filament\Widgets;

use App\Models\User;
use Filament\Widgets\ChartWidget;

/** How long learners have been Muslim — how many are brand new and need the most support. */
class TimeInIslamChart extends ChartWidget
{
    public static function canView(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    protected static ?string $heading = 'How long they have been Muslim';

    protected static ?int $sort = 3;

    protected static ?string $pollingInterval = null;

    protected static ?string $maxHeight = '260px';

    protected function getData(): array
    {
        $buckets = ['Under 1 month' => 0, '1–6 months' => 0, '6–12 months' => 0, '1–3 years' => 0, 'Over 3 years' => 0, 'Not set' => 0];

        User::whereNotIn('role', User::STAFF_ROLES)->pluck('muslim_since')->each(function ($since) use (&$buckets) {
            $months = $since?->diffInMonths(today());
            $buckets[match (true) {
                $months === null => 'Not set',
                $months < 1 => 'Under 1 month',
                $months < 6 => '1–6 months',
                $months < 12 => '6–12 months',
                $months < 36 => '1–3 years',
                default => 'Over 3 years',
            }]++;
        });

        return [
            'datasets' => [[
                'label' => 'Learners',
                'data' => array_values($buckets),
                'backgroundColor' => ['#10B981', '#34D399', '#6EE7B7', '#3B82F6', '#6366F1', '#D1D5DB'],
                'borderRadius' => 6,
            ]],
            'labels' => array_keys($buckets),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => ['legend' => ['display' => false]],
            'scales' => ['y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]],
        ];
    }
}
