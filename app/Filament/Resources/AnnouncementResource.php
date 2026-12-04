<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\AdminOnly;
use App\Filament\ImageUpload;
use App\Filament\Resources\AnnouncementResource\Pages;
use App\Models\Announcement;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Concerns\Translatable;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class AnnouncementResource extends Resource
{
    use AdminOnly;
    use Translatable;

    protected static ?string $model = Announcement::class;

    protected static ?string $navigationIcon = 'heroicon-o-megaphone';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('title')
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),
                ImageUpload::make('image', 'announcements')
                    ->imageEditor()
                    ->imageEditorAspectRatios(['4:3'])
                    ->columnSpanFull(),
                Forms\Components\Textarea::make('body')
                    ->label('Caption')
                    ->required()
                    ->rows(3)
                    ->maxLength(280)
                    ->helperText('Shown on the home screen card — keep it short.')
                    ->columnSpanFull(),
                Forms\Components\Toggle::make('is_published')
                    ->default(true)
                    ->live(),
                Forms\Components\DateTimePicker::make('published_at')
                    ->default(now())
                    ->timezone(config('cms.timezone'))
                    ->helperText('Ethiopian time.')
                    ->visible(fn (Forms\Get $get) => $get('is_published')),
                Forms\Components\Toggle::make('push_requested')
                    ->label('Also send it as a push notification')
                    ->helperText(fn (?Announcement $record) => $record?->pushed_at
                        ? 'Sent '.$record->pushed_at->timezone(config('cms.timezone'))->format('M j, H:i').'. It is only sent once.'
                        : 'To learners with notifications on (phone app and browser), once, when it is published.')
                    ->default(true)
                    ->disabled(fn (?Announcement $record) => (bool) $record?->pushed_at)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('published_at', 'desc')
            ->columns([
                Tables\Columns\ImageColumn::make('image')->disk('public'),
                Tables\Columns\TextColumn::make('title')->searchable(),
                Tables\Columns\IconColumn::make('is_published')->boolean(),
                Tables\Columns\TextColumn::make('published_at')->dateTime(timezone: config('cms.timezone')),
                Tables\Columns\IconColumn::make('pushed_at')->label('Pushed')->boolean()->getStateUsing(fn (Announcement $record) => (bool) $record->pushed_at),
                Tables\Columns\TextColumn::make('creator.name')->label('Posted by'),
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
            'index' => Pages\ListAnnouncements::route('/'),
            'create' => Pages\CreateAnnouncement::route('/create'),
            'edit' => Pages\EditAnnouncement::route('/{record}/edit'),
        ];
    }
}
