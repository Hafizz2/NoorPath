<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\AdminOnly;
use App\Filament\LearnerActions;
use App\Filament\Resources\UserResource\Pages;
use App\Filament\Resources\UserResource\RelationManagers;
use App\Models\City;
use App\Models\User;
use App\Support\LocalDay;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Hash;

class UserResource extends Resource
{
    use AdminOnly;

    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('email')
                    ->email()
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(255),
                Forms\Components\TextInput::make('phone')
                    ->tel()
                    ->maxLength(30),
                Forms\Components\Select::make('city_id')
                    ->label('City')
                    ->options(fn () => City::options())
                    ->searchable(),
                Forms\Components\DatePicker::make('muslim_since')
                    ->label('Muslim since'),
                Forms\Components\Select::make('role')
                    ->options(['user' => 'Learner', 'editor' => 'Editor — writes lessons', 'admin' => 'Admin — full access'])
                    ->helperText('Editors write lessons, guides and quizzes; an admin publishes them.')
                    ->required(),
                Forms\Components\TextInput::make('password')
                    ->password()
                    ->dehydrateStateUsing(fn ($state) => Hash::make($state))
                    ->dehydrated(fn ($state) => filled($state))
                    ->required(fn (string $context) => $context === 'create')
                    ->maxLength(255),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->with('city')
                ->withCount(['progress as lessons_done' => fn ($q) => $q->whereNotNull('completed_at')])
                // When their phone app last sent anything (an old date while they say they use the app: it isn't syncing).
                ->withMax('syncEvents as last_app_sync', 'created_at'))
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->description(fn (User $record) => $record->phone ?: $record->email)
                    ->searchable(['name', 'email', 'phone']),
                Tables\Columns\TextColumn::make('city.name')->label('City')->toggleable(),
                Tables\Columns\TextColumn::make('role')->badge()
                    ->color(fn (string $state) => match ($state) {
                        'admin' => 'danger',
                        'editor' => 'info',
                        default => 'gray',
                    })
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('last_activity_date')->label('Last active')->since()->sortable()->placeholder('Never'),
                Tables\Columns\TextColumn::make('streak')
                    ->label('Streak')
                    ->state(fn (User $record) => $record->currentStreak())
                    ->icon('heroicon-m-fire')
                    ->color(fn (int $state) => $state >= 7 ? 'warning' : 'gray'),
                Tables\Columns\TextColumn::make('last_app_sync')->label('Last app sync')->since()->sortable()->placeholder('—')->toggleable(),
                Tables\Columns\TextColumn::make('lessons_done')->label('Lessons')->sortable(),
                Tables\Columns\TextColumn::make('points_total')->label('Points')->sortable(),
                Tables\Columns\TextColumn::make('gems_total')->label('Gems')->sortable(),
                Tables\Columns\TextColumn::make('muslim_since')->label('Muslim for')->since()->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('created_at')->label('Joined')->since()->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('role')
                    ->options(['user' => 'Learner', 'editor' => 'Editor', 'admin' => 'Admin']),
                Tables\Filters\SelectFilter::make('activity')
                    ->label('Activity')
                    ->options([
                        'today' => 'Active today',
                        'week' => 'Active this week',
                        'away' => 'Away for 2+ weeks',
                        'never' => 'Never started',
                    ])
                    ->query(fn (Builder $query, array $data) => match ($data['value'] ?? null) {
                        'today' => $query->whereDate('last_activity_date', LocalDay::today()),
                        'week' => $query->whereDate('last_activity_date', '>=', LocalDay::today()->subDays(6)),
                        'away' => $query->whereDate('last_activity_date', '<', LocalDay::today()->subDays(14)),
                        'never' => $query->whereNull('last_activity_date'),
                        default => $query,
                    }),
                Tables\Filters\Filter::make('streak_week')
                    ->label('On a 7+ day streak')
                    ->query(fn (Builder $query) => $query->where('current_streak_days', '>=', 7)
                        ->whereDate('last_activity_date', '>=', LocalDay::today()->subDay())),
                Tables\Filters\Filter::make('notifications')
                    ->label('Has phone notifications on')
                    ->query(fn (Builder $query) => $query->whereHas('pushSubscriptions')),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()->label('Progress'),
                Tables\Actions\Action::make('gift')
                    ->label('Gift')
                    ->icon('heroicon-o-gift')
                    ->color('warning')
                    ->modalHeading(fn (User $record) => 'Give '.$record->name.' a gift')
                    ->modalWidth('md')
                    ->form(LearnerActions::giftForm())
                    ->action(fn (User $record, array $data) => LearnerActions::giveGift($record, $data)),
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\Action::make('message')
                        ->label('Send a message')
                        ->icon('heroicon-o-chat-bubble-left-ellipsis')
                        ->form(LearnerActions::messageForm())
                        ->action(fn (User $record, array $data) => LearnerActions::sendMessage($record, $data)),
                    Tables\Actions\EditAction::make(),
                    Tables\Actions\DeleteAction::make(),
                ]),
            ])
            ->bulkActions([
                Tables\Actions\BulkAction::make('gift')
                    ->label('Give a gift')
                    ->icon('heroicon-o-gift')
                    ->color('warning')
                    ->form(LearnerActions::giftForm())
                    ->action(fn (Collection $records, array $data) => LearnerActions::giveGift($records, $data))
                    ->deselectRecordsAfterCompletion(),
                Tables\Actions\BulkAction::make('message')
                    ->label('Send a message')
                    ->icon('heroicon-o-chat-bubble-left-ellipsis')
                    ->form(LearnerActions::messageForm())
                    ->action(fn (Collection $records, array $data) => LearnerActions::sendMessage($records, $data))
                    ->deselectRecordsAfterCompletion(),
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    /** A learner's page: who they are and how they're doing (relation managers list the details). */
    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Infolists\Components\Section::make('Learner')
                ->columns(['default' => 2, 'lg' => 4])
                ->schema([
                    Infolists\Components\TextEntry::make('name'),
                    Infolists\Components\TextEntry::make('phone')->copyable()->placeholder('—'),
                    Infolists\Components\TextEntry::make('email')->copyable(),
                    Infolists\Components\TextEntry::make('city.name')->label('City')->placeholder('—'),
                    Infolists\Components\TextEntry::make('muslim_since')->label('Muslim since')->date()
                        ->helperText(fn (User $record) => $record->muslim_since?->diffForHumans(null, true))
                        ->placeholder('—'),
                    Infolists\Components\TextEntry::make('created_at')->label('Joined')->since(),
                    Infolists\Components\TextEntry::make('last_activity_date')->label('Last active')->since()->placeholder('Never'),
                    Infolists\Components\TextEntry::make('reminders')
                        ->label('Daily reminder')
                        ->state(fn (User $record) => $record->pushSubscriptions()->exists()
                            ? ($record->reminders_enabled ? 'On, at '.sprintf('%02d:00', $record->reminder_hour) : 'Off')
                            : 'Notifications not turned on')
                        ->badge()
                        ->color(fn (string $state) => str_starts_with($state, 'On') ? 'success' : 'gray'),
                ]),

            Infolists\Components\Section::make('Progress')
                ->columns(['default' => 2, 'lg' => 4])
                ->schema([
                    Infolists\Components\TextEntry::make('current_streak')->label('Current streak')
                        ->state(fn (User $record) => $record->currentStreak().' days')
                        ->icon('heroicon-m-fire')->iconColor('warning')->size('lg')->weight('bold'),
                    Infolists\Components\TextEntry::make('longest_streak_days')->label('Longest streak')
                        ->formatStateUsing(fn ($state) => $state.' days')->size('lg'),
                    Infolists\Components\TextEntry::make('points_total')->label('Points')->size('lg')->weight('bold'),
                    Infolists\Components\TextEntry::make('gems_total')->label('Gems')->icon('heroicon-m-sparkles')->size('lg')->weight('bold'),
                    Infolists\Components\TextEntry::make('lessons_done')->label('Lessons finished')
                        ->state(fn (User $record) => $record->progress()->whereNotNull('completed_at')->count()),
                    Infolists\Components\TextEntry::make('quizzes_passed')->label('Quizzes passed')
                        ->state(fn (User $record) => $record->progress()->where('quiz_passed', true)->count()),
                    Infolists\Components\TextEntry::make('average_score')->label('Average quiz score')
                        ->state(fn (User $record) => ($avg = $record->progress()->whereNotNull('quiz_score_percent')->avg('quiz_score_percent')) === null ? '—' : round($avg).'%'),
                    Infolists\Components\TextEntry::make('tasks_week')->label('Daily tasks, last 7 days')
                        ->state(fn (User $record) => $record->checklistLogs()->where('log_date', '>=', LocalDay::today()->subDays(6))->count()),
                    Infolists\Components\TextEntry::make('badges.name')->label('Badges')->badge()->placeholder('None yet')->columnSpanFull(),
                ]),
        ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\ProgressRelationManager::class,
            RelationManagers\PointsLedgerRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'view' => Pages\ViewUser::route('/{record}'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}
