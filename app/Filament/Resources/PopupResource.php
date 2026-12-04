<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\AdminOnly;
use App\Filament\ImageUpload;
use App\Filament\Resources\PopupResource\Pages;
use App\Filament\Resources\PopupResource\RelationManagers\AcknowledgementsRelationManager;
use App\Models\Popup;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Concerns\Translatable;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Notifications → Pop-ups: a message that pops up on the learner's screen
 * when they open the web app or the phone app, until they tap OK. The list
 * shows how many learners saw (tapped OK on) each one, on the web and in the app.
 */
class PopupResource extends Resource
{
    use AdminOnly;
    use Translatable;

    protected static ?string $model = Popup::class;

    protected static ?string $navigationIcon = 'heroicon-o-bell-alert';

    protected static ?string $navigationGroup = 'Notifications';

    protected static ?string $navigationLabel = 'Pop-ups';

    protected static ?string $modelLabel = 'pop-up';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('title')->required()->maxLength(120)->columnSpanFull(),
            Forms\Components\Textarea::make('body')->label('Message')->required()->rows(4)->maxLength(1000)->columnSpanFull(),
            ImageUpload::make('image', 'popups')->imageEditor()->columnSpanFull(),
            Forms\Components\TextInput::make('button_label')->label('Button text (optional)')->placeholder('OK')->maxLength(30),
            Forms\Components\TextInput::make('link_url')->label('Link (optional)')
                ->helperText('Opens after OK, e.g. /app/lessons/12 or https://…')
                ->regex('#^(/|https?://)#')
                ->validationMessages(['regex' => 'Start the link with / (a page of Rihla) or https://.'])
                ->maxLength(255),
            Forms\Components\Toggle::make('is_active')->label('Show it')->default(true)->columnSpanFull(),
            // Typed in Ethiopian time, stored in UTC (as the server compares them).
            Forms\Components\DateTimePicker::make('starts_at')->label('From (optional, Ethiopian time)')->timezone(config('cms.timezone')),
            Forms\Components\DateTimePicker::make('ends_at')->label('Until (optional, Ethiopian time)')->timezone(config('cms.timezone'))->after('starts_at'),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount([
                'acknowledgements',
                'acknowledgements as web_count' => fn ($q) => $q->where('platform', 'web'),
                'acknowledgements as app_count' => fn ($q) => $q->where('platform', 'app'),
            ]))
            ->columns([
                Tables\Columns\TextColumn::make('title')->searchable()->wrap(),
                Tables\Columns\IconColumn::make('is_active')->label('On')->boolean(),
                Tables\Columns\TextColumn::make('status')->badge()
                    ->state(fn (Popup $record) => Popup::live()->whereKey($record->id)->exists() ? 'Showing' : 'Not showing')
                    ->color(fn (string $state) => $state === 'Showing' ? 'success' : 'gray'),
                Tables\Columns\TextColumn::make('acknowledgements_count')->label('Seen by')->sortable()
                    ->description(fn (Popup $record) => self::share((int) $record->acknowledgements_count)),
                Tables\Columns\TextColumn::make('web_count')->label('Web')->toggleable(),
                Tables\Columns\TextColumn::make('app_count')->label('App')->toggleable(),
                Tables\Columns\TextColumn::make('ends_at')->label('Until')->dateTime(timezone: config('cms.timezone'))->placeholder('—')->toggleable(),
                Tables\Columns\TextColumn::make('created_at')->label('Created')->since()->toggleable(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()->label('Who saw it'),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Infolists\Components\TextEntry::make('title'),
            Infolists\Components\TextEntry::make('seen')->label('Seen by')
                ->state(fn (Popup $record) => $record->acknowledgements()->count().' learners · '.self::share($record->acknowledgements()->count())),
            Infolists\Components\TextEntry::make('body')->label('Message')->columnSpanFull(),
            Infolists\Components\TextEntry::make('split')->label('Where')
                ->state(fn (Popup $record) => 'Web: '.$record->acknowledgements()->where('platform', 'web')->count()
                    .' · App: '.$record->acknowledgements()->where('platform', 'app')->count()),
        ])->columns(2);
    }

    /** "12% of 340 learners". */
    private static function share(int $count): string
    {
        $learners = User::whereNotIn('role', User::STAFF_ROLES)->count();

        return $learners ? round($count * 100 / $learners).'% of '.$learners.' learners' : '';
    }

    public static function getRelations(): array
    {
        return [AcknowledgementsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPopups::route('/'),
            'create' => Pages\CreatePopup::route('/create'),
            'view' => Pages\ViewPopup::route('/{record}'),
            'edit' => Pages\EditPopup::route('/{record}/edit'),
        ];
    }
}
