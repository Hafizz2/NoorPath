<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\AdminOnly;
use App\Filament\Resources\MentorResource\Pages;
use App\Models\City;
use App\Models\Mentor;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class MentorResource extends Resource
{
    use AdminOnly;

    protected static ?string $model = Mentor::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-group';

    protected static ?string $navigationGroup = 'Community';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->label('Full name')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('phone')
                    ->label('Phone number')
                    ->tel()
                    ->placeholder('+251 9XX XXX XXX')
                    ->required()
                    ->maxLength(30),
                Forms\Components\TextInput::make('telegram')
                    ->label('Telegram username')
                    ->prefix('@')
                    ->placeholder('username')
                    ->helperText('Learners tap "Telegram" to message this mentor. A t.me link works too.')
                    ->rule('regex:/^@?(https?:\/\/)?(www\.)?((t|telegram)\.me\/)?[A-Za-z][A-Za-z0-9_]{3,31}$/')
                    ->validationMessages(['regex' => 'Use the Telegram username, e.g. @abdul_hafiz (letters, numbers and _).'])
                    ->maxLength(60),
                Forms\Components\Select::make('city_id')
                    ->label('City')
                    ->relationship('city', 'id', fn ($query) => $query->orderBy('order'))
                    ->getOptionLabelFromRecordUsing(fn (City $city) => $city->name)
                    ->searchable()
                    ->preload()
                    ->required()
                    ->helperText('Missing a city? Add it under Settings → Cities.'),
                Forms\Components\TextInput::make('address')
                    ->label('Area / landmark')
                    ->placeholder('e.g. Piassa, near Anwar Mosque')
                    ->maxLength(255),
                Forms\Components\Toggle::make('is_active')
                    ->label('Show in the app')
                    ->default(true),
                Forms\Components\TextInput::make('order')
                    ->numeric()
                    ->default(0)
                    ->helperText('Lower numbers show first within a city.'),
            ])
            ->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('city_id')
            ->columns([
                Tables\Columns\TextColumn::make('name')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('phone')->searchable()->copyable(),
                Tables\Columns\TextColumn::make('telegram')
                    ->formatStateUsing(fn (?string $state) => $state ? '@'.$state : null)
                    ->url(fn ($record) => $record->telegram_url, shouldOpenInNewTab: true)
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('city.name')->label('City')->badge(),
                Tables\Columns\TextColumn::make('address')->label('Area / landmark')->toggleable(),
                Tables\Columns\IconColumn::make('is_active')->label('Shown')->boolean(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('city_id')
                    ->label('City')
                    ->options(fn () => City::options()),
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

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageMentors::route('/'),
        ];
    }
}
