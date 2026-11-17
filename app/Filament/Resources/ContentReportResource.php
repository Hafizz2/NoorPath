<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ContentReportResource\Pages;
use App\Models\Comment;
use App\Models\CommunityPost;
use App\Models\ContentReport;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Posts and replies learners reported from the app. Hiding takes the post
 * or reply out of the community straight away; "Keep" closes the report.
 * (Google Play requires that reported content is reviewed.)
 */
class ContentReportResource extends Resource
{
    protected static ?string $model = ContentReport::class;

    protected static ?string $navigationIcon = 'heroicon-o-flag';

    protected static ?string $navigationGroup = 'Community';

    protected static ?string $navigationLabel = 'Reports';

    protected static ?string $modelLabel = 'report';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $open = ContentReport::where('status', 'open')->count();

        return $open ? (string) $open : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['reporter', 'reportable']))
            ->defaultSort('created_at', 'desc')
            ->description('Open reports first. Read the post or reply, then hide it or keep it.')
            ->columns([
                Tables\Columns\TextColumn::make('status')->badge()
                    ->color(fn (string $state) => match ($state) { 'open' => 'danger', 'resolved' => 'success', default => 'gray' }),
                Tables\Columns\TextColumn::make('reportable_type')->label('What')
                    ->formatStateUsing(fn (string $state) => $state === 'post' ? 'Post' : 'Reply'),
                Tables\Columns\TextColumn::make('content')->label('Text')->wrap()->limit(160)
                    ->state(fn (ContentReport $record) => $record->reportable
                        ? trim(($record->reportable->title ?? '').' '.$record->reportable->body)
                        : '(deleted)'),
                Tables\Columns\TextColumn::make('reason')->badge(),
                Tables\Columns\TextColumn::make('details')->wrap()->limit(120)->toggleable(),
                Tables\Columns\TextColumn::make('reporter.name')->label('Reported by'),
                Tables\Columns\TextColumn::make('created_at')->label('When')->since()->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->options(['open' => 'Open', 'resolved' => 'Hidden', 'dismissed' => 'Kept'])->default('open'),
            ])
            ->actions([
                Tables\Actions\Action::make('hide')
                    ->label('Hide it')
                    ->icon('heroicon-o-eye-slash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (ContentReport $record) => $record->status === 'open' && $record->reportable)
                    ->action(function (ContentReport $record) {
                        $content = $record->reportable;
                        if ($content instanceof CommunityPost || $content instanceof Comment) {
                            $content->update(['status' => 'rejected']);
                        }
                        // Every open report about the same post or reply is handled by this.
                        ContentReport::where('reportable_type', $record->reportable_type)->where('reportable_id', $record->reportable_id)
                            ->where('status', 'open')->update(['status' => 'resolved', 'handled_by' => auth()->id(), 'handled_at' => now()]);
                    }),
                Tables\Actions\Action::make('keep')
                    ->label('Keep it')
                    ->icon('heroicon-o-check')
                    ->visible(fn (ContentReport $record) => $record->status === 'open')
                    ->action(fn (ContentReport $record) => $record->update(['status' => 'dismissed', 'handled_by' => auth()->id(), 'handled_at' => now()])),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListContentReports::route('/'),
        ];
    }
}
