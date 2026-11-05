<?php

namespace App\Filament\Resources\UserResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

/** Every point a learner earned or lost, and why — lessons, quizzes, daily tasks, gifts. */
class PointsLedgerRelationManager extends RelationManager
{
    protected static string $relationship = 'pointsLedger';

    protected static ?string $title = 'Points history';

    protected static ?string $icon = 'heroicon-o-sparkles';

    private const SOURCES = ['lesson' => 'Lesson', 'quiz' => 'Quiz', 'checklist' => 'Daily task', 'gift' => 'Gift'];

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('created_at')->label('When')->since()->sortable(),
                Tables\Columns\TextColumn::make('source_type')->label('From')->badge()
                    ->formatStateUsing(fn (string $state) => self::SOURCES[$state] ?? $state)
                    ->color(fn (string $state) => $state === 'gift' ? 'warning' : 'gray'),
                Tables\Columns\TextColumn::make('points')
                    ->formatStateUsing(fn (int $state) => ($state > 0 ? '+' : '').$state)
                    ->color(fn (int $state) => $state < 0 ? 'danger' : 'success'),
                Tables\Columns\TextColumn::make('description')->wrap(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('source_type')->label('From')->options(self::SOURCES),
            ]);
    }
}
