<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\AdminOnly;
use App\Filament\Resources\BadgeResource\Pages;
use App\Models\Badge;
use App\Services\GamificationService;
use App\Support\BadgeRules;
use App\Support\Icons;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Concerns\Translatable;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

/**
 * Gamification → Badges: what a learner earns, and the rule for earning it
 * ("finish 10 lessons", "a 30-day streak"…). Badges are given automatically
 * the moment a learner meets the rule (App\Support\BadgeRules); a new or
 * changed rule can also be given at once to everyone who already meets it.
 */
class BadgeResource extends Resource
{
    use AdminOnly;
    use Translatable;

    protected static ?string $model = Badge::class;

    protected static ?string $navigationIcon = 'heroicon-o-trophy';

    protected static ?string $navigationGroup = 'Gamification';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('The badge')
                    ->description('Write it in each language (switch language at the top right). Amharic first.')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->maxLength(80)
                            ->placeholder('e.g. ትጉህ ተማሪ')
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (string $operation, $state, Forms\Set $set, Forms\Get $get) {
                                if ($operation === 'create' && blank($get('slug'))) {
                                    $set('slug', str($state)->slug() ?: 'badge-'.str()->random(6));
                                }
                            }),
                        Forms\Components\Textarea::make('description')
                            ->label('What it says to the learner')
                            ->placeholder('e.g. You finished 10 lessons. MashaAllah!')
                            ->rows(2)
                            ->maxLength(200),
                        Forms\Components\Select::make('icon')
                            ->label('Icon')
                            ->options(self::iconOptions())
                            ->allowHtml()
                            ->searchable()
                            ->default('award')
                            ->required(),
                        Forms\Components\TextInput::make('slug')
                            ->label('Short code')
                            ->helperText('Used inside the app only; letters, numbers and dashes.')
                            ->required()
                            ->alphaDash()
                            ->unique(ignoreRecord: true)
                            ->maxLength(80),
                    ])->columns(2),

                Forms\Components\Section::make('The rule')
                    ->description('Given automatically the moment a learner meets it.')
                    ->schema([
                        Forms\Components\Select::make('criteria.type')
                            ->label('Earned when')
                            ->options(BadgeRules::options())
                            ->required()
                            ->live(),
                        Forms\Components\TextInput::make('criteria.value')
                            ->label('reaches')
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->maxValue(100000)
                            ->required()
                            ->live(onBlur: true)
                            ->suffix(fn (Forms\Get $get) => BadgeRules::TYPES[$get('criteria.type')][1] ?? null),
                        Forms\Components\Placeholder::make('qualifying')
                            ->label('Learners who meet it today')
                            ->content(fn (Forms\Get $get) => filled($get('criteria.type')) && (int) $get('criteria.value') > 0
                                ? BadgeRules::qualifying(['type' => $get('criteria.type'), 'value' => (int) $get('criteria.value')])->count()
                                : '—')
                            ->columnSpanFull(),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('icon')
                    ->formatStateUsing(fn (?string $state) => new HtmlString(self::iconSvg($state ?: 'award', 22)))
                    ->html(),
                Tables\Columns\TextColumn::make('name')->searchable()->description(fn (Badge $record) => $record->description),
                Tables\Columns\TextColumn::make('rule')->state(fn (Badge $record) => BadgeRules::describe($record->criteria)),
                Tables\Columns\TextColumn::make('users_count')->counts('users')->label('Earned by')->sortable(),
            ])
            ->headerActions([
                Tables\Actions\Action::make('awardAll')
                    ->label('Give badges to everyone who qualifies')
                    ->icon('heroicon-o-sparkles')
                    ->requiresConfirmation()
                    ->modalDescription('Checks every learner against every badge rule now, and gives the badges they already earned (each learner is told). Badges are also given automatically as learners learn.')
                    ->action(fn () => self::awardEveryone()),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    /** Every badge to every learner who meets its rule and doesn't have it yet. */
    public static function awardEveryone(): void
    {
        $given = 0;
        $gamification = app(GamificationService::class);

        foreach (Badge::all() as $badge) {
            BadgeRules::qualifying($badge->criteria)
                ->whereDoesntHave('badges', fn ($q) => $q->whereKey($badge->id))
                ->chunkById(200, function ($users) use ($gamification, &$given) {
                    foreach ($users as $user) {
                        $before = $user->badges()->count();
                        $gamification->checkBadges($user);
                        $given += $user->badges()->count() - $before;
                    }
                });
        }

        Notification::make()->title($given ? "Gave {$given} badges." : 'Everyone already has the badges they earned.')->success()->send();
    }

    /** The app's own icons (the ones learners see), with a preview. */
    private static function iconOptions(): array
    {
        $names = ['award', 'trophy', 'star', 'flame', 'check-circle', 'book-open', 'book', 'graduation-cap', 'target', 'gem', 'heart',
            'sparkles', 'moon', 'sun', 'droplet', 'calendar', 'square-check', 'map', 'message-circle', 'users', 'zap', 'gift', 'landmark'];

        return collect($names)->mapWithKeys(fn ($name) => [$name => '<span style="display:inline-flex;align-items:center;gap:8px">'.self::iconSvg($name, 18).$name.'</span>'])->all();
    }

    private static function iconSvg(string $name, int $size): string
    {
        $icon = Icons::get($name);

        return '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="'.($icon['filled'] ? 'currentColor' : 'none').'" stroke="'.($icon['filled'] ? 'none' : 'currentColor').'" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color:#B8893F">'.$icon['body'].'</svg>';
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBadges::route('/'),
            'create' => Pages\CreateBadge::route('/create'),
            'edit' => Pages\EditBadge::route('/{record}/edit'),
        ];
    }
}
