<?php

namespace App\Filament\Widgets;

use App\Models\City;
use App\Models\User;
use Filament\Widgets\ChartWidget;

/** Where learners live: the six biggest cities, the rest grouped as "Other". */
class LearnersByCity extends ChartWidget
{
    public static function canView(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    protected static ?string $heading = 'Learners by city';

    protected static ?int $sort = 3;

    protected static ?string $pollingInterval = null;

    protected static ?string $maxHeight = '260px';

    private const COLORS = ['#3B82F6', '#10B981', '#F59E0B', '#8B5CF6', '#EF4444', '#14B8A6', '#9CA3AF'];

    protected function getData(): array
    {
        $counts = User::whereNotIn('role', User::STAFF_ROLES)
            ->selectRaw('city_id, count(*) as total')
            ->groupBy('city_id')
            ->orderByDesc('total')
            ->pluck('total', 'city_id');

        $names = City::whereIn('id', $counts->keys()->filter())->get()
            ->mapWithKeys(fn (City $city) => [$city->id => $city->getTranslation('name', config('cms.default_locale'))]);

        $top = $counts->filter(fn ($total, $cityId) => $cityId)->take(6);
        $other = $counts->sum() - $top->sum();

        $labels = $top->keys()->map(fn ($id) => $names[$id] ?? '—')->all();
        $data = $top->values()->all();
        if ($other > 0) {
            $labels[] = 'Other / not set';
            $data[] = $other;
        }

        return [
            'datasets' => [[
                'data' => $data,
                'backgroundColor' => array_slice(self::COLORS, 0, count($data)),
                'borderWidth' => 0,
            ]],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => ['legend' => ['position' => 'right']],
            'scales' => ['x' => ['display' => false], 'y' => ['display' => false]],
        ];
    }
}
