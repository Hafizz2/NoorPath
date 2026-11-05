<?php

namespace App\Filament\Resources\LevelResource\RelationManagers;

use App\Filament\AdminFields;
use App\Filament\Resources\LessonResource;
use App\Models\Lesson;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\Concerns\Translatable;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class LessonsRelationManager extends RelationManager
{
    use Translatable;

    protected static string $relationship = 'lessons';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('title')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('points')
                    ->label('Points for finishing')
                    ->numeric()
                    ->default(10)
                    ->required(),
                AdminFields::published(),
                AdminFields::advanced([
                    AdminFields::slug('lesson', fn () => Lesson::query()->where('level_id', $this->getOwnerRecord()->id)),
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
                Tables\Columns\TextColumn::make('questions_count')->counts('questions')->label('Quiz questions')->badge()
                    ->color(fn (int $state) => $state > 0 ? 'success' : 'warning'),
                Tables\Columns\IconColumn::make('is_published')->boolean(),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\Action::make('editContent')
                    ->label('Edit lesson & quiz')
                    ->icon('heroicon-o-pencil-square')
                    ->url(fn ($record) => LessonResource::getUrl('edit', ['record' => $record])),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}
