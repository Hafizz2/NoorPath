<?php

namespace App\Filament;

use App\Support\ArticleContent;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Illuminate\Support\Str;

/**
 * The article editor shared by Lessons and Guides.
 *
 * Admins pick a block from a visual picker ("Add block" → Text, Step,
 * Image, …) and only see that block's own fields. Content is still stored
 * in the flat shape the app renders — [{type: 'step', title: …}, …] — so
 * existing lessons keep working; this class converts to and from the
 * Filament Builder's [{type, data: {…}}] shape at the form boundary.
 */
class ContentBlocks
{
    public static function make(string $mediaDirectory = 'lessons/media'): Builder
    {
        return Builder::make('content')
            ->hiddenLabel()
            ->blocks(self::blocks($mediaDirectory))
            // Runs after the block fields have hydrated, so items already in
            // Builder shape are only re-keyed; the edit pages convert stored
            // content up front (see PreparesContentBlocks).
            ->afterStateHydrated(static function (Builder $component, $state): void {
                $items = [];
                foreach ((array) $state as $item) {
                    $item = is_array($item['data'] ?? null) ? $item : (self::toBuilderState([$item])[0] ?? null);
                    if ($item) {
                        $items[$component->generateUuid() ?? count($items)] = $item;
                    }
                }
                $component->state($items);
            })
            ->mutateDehydratedStateUsing(static fn (?array $state): array => self::normalize($state))
            ->addActionLabel('Add block')
            ->addBetweenActionLabel('Insert block here')
            ->blockPickerColumns(['default' => 2, 'md' => 3])
            ->blockPickerWidth('2xl')
            ->blockNumbers(false)
            ->collapsible()
            ->cloneable()
            ->reorderableWithButtons()
            ->columnSpanFull();
    }

    /** @return array<Block> */
    private static function blocks(string $dir): array
    {
        return [
            Block::make('paragraph')
                ->label(fn (?array $state) => self::preview('Text', $state['text'] ?? null))
                ->icon('heroicon-o-bars-3-bottom-left')
                ->schema([
                    Textarea::make('text')->hiddenLabel()->placeholder('Write a paragraph…')->rows(4)->required(),
                    Toggle::make('lead')->label('Intro paragraph (larger text)'),
                ]),

            Block::make('heading')
                ->label(fn (?array $state) => self::preview('Heading', $state['text'] ?? null))
                ->icon('heroicon-o-hashtag')
                ->schema([
                    TextInput::make('text')->hiddenLabel()->placeholder('Section heading')->required()->maxLength(255),
                ]),

            Block::make('step')
                ->label(fn (?array $state) => self::preview('Step', $state['title'] ?? null))
                ->icon('heroicon-o-list-bullet')
                ->schema([
                    TextInput::make('title')->placeholder('e.g. Wash your hands')->required()->maxLength(255),
                    TextInput::make('badge')->label('Tag (optional)')->placeholder('e.g. 3 TIMES')->maxLength(30),
                    Textarea::make('text')->label('Instructions')->rows(3)->required()->columnSpanFull(),
                    self::upload('image', $dir)->label('Picture (optional)')->columnSpanFull(),
                ])
                ->columns(2),

            Block::make('image')
                ->label(fn (?array $state) => self::preview('Image', $state['caption'] ?? null))
                ->icon('heroicon-o-photo')
                ->schema([
                    self::upload('url', $dir)->hiddenLabel()->required(),
                    TextInput::make('caption')->placeholder('Caption (optional)')->maxLength(255),
                ]),

            Block::make('video')
                ->label(fn (?array $state) => self::preview('Video', $state['caption'] ?? null))
                ->icon('heroicon-o-play-circle')
                ->schema([
                    TextInput::make('video_url')->label('YouTube link')->url()->placeholder('https://www.youtube.com/watch?v=…')->columnSpanFull(),
                    self::upload('poster', $dir)->label('Thumbnail (optional)')->columnSpanFull(),
                    TextInput::make('caption')->placeholder('Caption (optional)')->maxLength(255),
                    TextInput::make('duration')->placeholder('e.g. 4:32')->maxLength(20),
                ])
                ->columns(2),

            Block::make('quote')
                ->label(fn (?array $state) => self::preview('Qur\'an / Hadith', $state['citation'] ?? $state['text'] ?? null))
                ->icon('heroicon-o-chat-bubble-bottom-center-text')
                ->schema([
                    Textarea::make('text')->label('Quote')->rows(3)->required(),
                    TextInput::make('citation')->label('Source')->placeholder('e.g. Qur\'an 5:6 or Sahih Muslim')->maxLength(255),
                ]),

            Block::make('arabic')
                ->label(fn (?array $state) => self::preview('Arabic / Dua', $state['translation'] ?? null))
                ->icon('heroicon-o-language')
                ->schema([
                    Textarea::make('arabic')->label('Arabic')->rows(2)->required()->extraInputAttributes(['dir' => 'rtl', 'lang' => 'ar']),
                    Textarea::make('transliteration')->label('How to say it')->rows(2),
                    Textarea::make('translation')->label('Meaning')->rows(2),
                    TextInput::make('citation')->label('Source (optional)')->maxLength(255),
                ]),

            Block::make('note')
                ->label(fn (?array $state) => self::preview('Tip', $state['text'] ?? null))
                ->icon('heroicon-o-light-bulb')
                ->schema([
                    TextInput::make('label')->label('Title')->default('Good to know')->maxLength(50),
                    Textarea::make('text')->hiddenLabel()->rows(3)->required(),
                ]),

            Block::make('list')
                ->label(fn (?array $state) => 'Bullet list')
                ->icon('heroicon-o-queue-list')
                ->schema([
                    Repeater::make('items')
                        ->hiddenLabel()
                        ->schema([TextInput::make('text')->hiddenLabel()->placeholder('List item')->required()->maxLength(255)])
                        ->addActionLabel('Add item')
                        ->defaultItems(2)
                        ->reorderableWithButtons(),
                ]),

            Block::make('divider')
                ->label('Divider')
                ->icon('heroicon-o-minus'),

            Block::make('hero')
                ->label(fn (?array $state) => self::preview('Cover banner', $state['title'] ?? null))
                ->icon('heroicon-o-rectangle-group')
                ->schema([
                    TextInput::make('title')->required()->maxLength(255),
                    TextInput::make('eyebrow')->label('Small label above the title')->maxLength(255),
                    TextInput::make('read_time')->placeholder('e.g. 5 min read')->maxLength(50),
                    self::upload('image', $dir)->label('Picture (defaults to the cover image)'),
                ])
                ->columns(2),
        ];
    }

    /** Image upload for a block (resized to article width, stored as WebP). */
    private static function upload(string $name, string $dir): FileUpload
    {
        return ImageUpload::make($name, $dir, ImageUpload::CONTENT_WIDTH);
    }

    private static function preview(string $label, ?string $text): string
    {
        return filled($text) ? $label.' · '.Str::limit(strip_tags($text), 60) : $label;
    }

    public static function normalize($content): array
    {
        return ArticleContent::normalize($content);
    }

    /** Stored flat list → Builder items ([{type, data}]), ready for the form. */
    public static function toBuilderState($content): array
    {
        return array_map(function (array $block) {
            $data = collect($block)->except(['type', 'number'])->all();

            if ($block['type'] === 'list') {
                // Older lessons store [{bold, text}]; the editor has one line per item.
                $data['items'] = collect($block['items'] ?? [])
                    ->mapWithKeys(fn ($listItem) => [(string) Str::uuid() => ['text' => trim(($listItem['bold'] ?? '').' '.($listItem['text'] ?? ''))]])
                    ->all();
            }

            // Uploads are held as [uuid => path] inside the form.
            foreach (ArticleContent::FILE_FIELDS as $field) {
                if (is_string($data[$field] ?? null) && $data[$field] !== '') {
                    $data[$field] = [(string) Str::uuid() => $data[$field]];
                }
            }

            return ['type' => $block['type'], 'data' => $data];
        }, self::normalize($content));
    }
}
