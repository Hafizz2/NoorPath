<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\UserResource;
use App\Models\User;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/** Recent sign-ups, so the team can welcome new Muslims. */
class NewestMembers extends TableWidget
{
    /** Member numbers and names are for admins; editors only see content tools. */
    public static function canView(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Newest members';

    public function table(Table $table): Table
    {
        return $table
            ->query(User::query()->whereNotIn('role', User::STAFF_ROLES)->with('city')->latest()->limit(8))
            ->paginated(false)
            ->columns([
                Tables\Columns\TextColumn::make('name'),
                Tables\Columns\TextColumn::make('phone')->copyable()->placeholder('—'),
                Tables\Columns\TextColumn::make('city.name')->label('City')->placeholder('—'),
                Tables\Columns\TextColumn::make('muslim_since')->label('Muslim for')
                    ->formatStateUsing(fn ($state) => $state?->isToday() ? 'Just now' : $state?->diffForHumans(null, true))
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('created_at')->label('Joined')->since(),
            ])
            ->recordUrl(fn (User $record) => UserResource::getUrl('edit', ['record' => $record]));
    }
}
