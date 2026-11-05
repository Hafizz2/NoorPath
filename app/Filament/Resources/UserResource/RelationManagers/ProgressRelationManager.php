<?php

namespace App\Filament\Resources\UserResource\RelationManagers;

use App\Filament\Resources\LessonResource;
use App\Models\UserLessonProgress;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

/** The lessons a learner opened or finished, with their quiz score. */
class ProgressRelationManager extends RelationManager
{
    protected static string $relationship = 'progress';

    protected static ?string $title = 'Lessons';

    protected static ?string $icon = 'heroicon-o-academic-cap';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('lesson.level.path'))
            ->defaultSort('updated_at', 'desc')
            ->emptyStateHeading('No lessons yet')
            ->columns([
                Tables\Columns\TextColumn::make('lesson.title')->label('Lesson')->wrap()
                    ->url(fn (UserLessonProgress $record) => $record->lesson ? LessonResource::getUrl('edit', ['record' => $record->lesson]) : null),
                Tables\Columns\TextColumn::make('lesson.level.path.title')->label('Journey'),
                Tables\Columns\TextColumn::make('quiz_score_percent')->label('Quiz score')
                    ->formatStateUsing(fn ($state) => $state === null ? '—' : $state.'%')
                    ->badge()
                    ->color(fn (UserLessonProgress $record) => $record->quiz_passed ? 'success' : 'gray'),
                Tables\Columns\IconColumn::make('completed_at')->label('Finished')->boolean()
                    ->state(fn (UserLessonProgress $record) => $record->completed_at !== null),
                Tables\Columns\TextColumn::make('updated_at')->label('When')->since()->sortable(),
            ]);
    }
}
