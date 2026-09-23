<?php

namespace App\Filament\Resources\QuizResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\RelationManagers\Concerns\Translatable;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class QuestionsRelationManager extends RelationManager
{
    use Translatable;

    protected static string $relationship = 'questions';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Textarea::make('question')
                    ->required()
                    ->rows(2)
                    ->columnSpanFull(),
                Forms\Components\TagsInput::make('options')
                    ->required()
                    ->live()
                    ->minItems(2)
                    ->helperText('Press enter after each option. Add at least two.')
                    ->columnSpanFull(),
                Forms\Components\Select::make('correct_index')
                    ->label('Correct answer')
                    ->options(fn (Get $get) => collect($get('options') ?? [])->mapWithKeys(fn ($option, $index) => [$index => $option]))
                    ->required(),
                Forms\Components\TextInput::make('points')
                    ->numeric()
                    ->default(5)
                    ->required(),
                Forms\Components\Textarea::make('explanation')
                    ->rows(2)
                    ->columnSpanFull(),
                Forms\Components\TextInput::make('order')
                    ->numeric()
                    ->default(0)
                    ->required(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('question')
            ->defaultSort('order')
            ->reorderable('order')
            ->columns([
                Tables\Columns\TextColumn::make('order'),
                Tables\Columns\TextColumn::make('question')->limit(60),
                Tables\Columns\TextColumn::make('points'),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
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
}
