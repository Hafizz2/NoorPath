<?php

namespace App\Filament\Resources\PathResource\RelationManagers;

use App\Filament\AdminFields;
use App\Filament\Resources\LevelResource;
use App\Models\Level;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\Concerns\Translatable;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class LevelsRelationManager extends RelationManager
{
    use Translatable;

    protected static string $relationship = 'levels';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('title')
                    ->required()
                    ->maxLength(255),
                AdminFields::published(),
                AdminFields::advanced([
                    AdminFields::slug('level', fn ($record, Forms\Get $get) => Level::query()->where('path_id', $this->getOwnerRecord()->id)),
                    Forms\Components\TextInput::make('order')
                        ->label('Position')
                        ->numeric()
                        ->default(0)
                        ->required(),
                ]),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->defaultSort('order')
            ->reorderable('order')
            ->columns([
                Tables\Columns\TextColumn::make('order'),
                Tables\Columns\TextColumn::make('title'),
                Tables\Columns\TextColumn::make('lessons_count')->counts('lessons')->label('Lessons'),
                Tables\Columns\IconColumn::make('is_published')->boolean(),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\Action::make('manageLessons')
                    ->label('Manage Lessons')
                    ->icon('heroicon-o-book-open')
                    ->url(fn ($record) => LevelResource::getUrl('edit', ['record' => $record])),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}
