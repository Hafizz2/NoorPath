<?php

namespace App\Filament\Resources\PopupResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

/** Who tapped OK on this pop-up, when, and where (web or app). */
class AcknowledgementsRelationManager extends RelationManager
{
    protected static string $relationship = 'acknowledgements';

    protected static ?string $title = 'Seen by';

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('acknowledged_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('user.name')->label('Learner')->searchable(),
                Tables\Columns\TextColumn::make('user.email')->label('Email')->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('platform')->badge(),
                Tables\Columns\TextColumn::make('acknowledged_at')->label('Seen')->dateTime()->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('platform')->options(['web' => 'Web', 'app' => 'App']),
            ]);
    }

    public function isReadOnly(): bool
    {
        return true;
    }
}
