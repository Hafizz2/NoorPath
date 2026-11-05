<?php

namespace App\Filament;

use App\Support\Slug;
use Closure;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Get;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Small fields shared by the content forms, so authors never have to think
 * about technical details: URL names fill themselves in and "published" is
 * a decision only admins make.
 */
class AdminFields
{
    /**
     * Optional URL name: left empty, it's made from the title.
     *
     * @param  Closure(?Model, Get): Builder  $scope  records the name must be unique among
     */
    public static function slug(string $prefix, Closure $scope): TextInput
    {
        return TextInput::make('slug')
            ->label('URL name')
            ->helperText('Filled in automatically — you can leave it.')
            ->maxLength(255)
            ->dehydrateStateUsing(fn (?string $state, Get $get, ?Model $record) => filled($state)
                ? $state
                : Slug::unique($get('title'), $prefix, $scope($record, $get), $record?->getKey()));
    }

    public static function published(string $label = 'Published — learners can see it'): Toggle
    {
        $isAdmin = (bool) auth()->user()?->isAdmin();

        return Toggle::make('is_published')
            ->label($label)
            ->default($isAdmin)
            ->disabled(! $isAdmin)
            ->helperText($isAdmin ? null : 'An admin publishes it when it\'s ready.');
    }

    /** Collapsed box for the rarely-needed settings. */
    public static function advanced(array $schema): Section
    {
        return Section::make('Advanced')
            ->description('You can usually leave these alone.')
            ->collapsed()
            ->compact()
            ->schema($schema);
    }
}
