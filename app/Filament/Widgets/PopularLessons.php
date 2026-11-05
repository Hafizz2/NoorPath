<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\LessonResource;
use App\Models\Lesson;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/** The lessons people finish most, with how well they do on the quiz. */
class PopularLessons extends TableWidget
{
    public static function canView(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Most completed lessons';

    public function table(Table $table): Table
    {
        return $table
            ->query(Lesson::query()
                ->with('level.path')
                ->withCount(['progress as completions' => fn ($q) => $q->whereNotNull('completed_at')])
                ->withAvg('progress as average_score', 'quiz_score_percent')
                ->whereHas('progress', fn ($q) => $q->whereNotNull('completed_at'))
                ->orderByDesc('completions')
                ->limit(8))
            ->paginated(false)
            ->emptyStateHeading('No lessons completed yet')
            ->emptyStateIcon('heroicon-o-academic-cap')
            ->columns([
                Tables\Columns\TextColumn::make('title')->wrap(),
                Tables\Columns\TextColumn::make('level.path.title')->label('Journey'),
                Tables\Columns\TextColumn::make('completions')->label('Completed')->badge()->color('info'),
                Tables\Columns\TextColumn::make('average_score')
                    ->label('Average quiz score')
                    ->formatStateUsing(fn ($state) => $state === null ? '—' : round($state).'%')
                    ->color(fn ($state) => $state === null ? 'gray' : ($state >= 70 ? 'success' : 'warning')),
            ])
            ->recordUrl(fn (Lesson $record) => LessonResource::getUrl('edit', ['record' => $record]));
    }
}
