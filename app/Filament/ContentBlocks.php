<?php

namespace App\Filament;

use App\Support\ArticleContent;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Forms\Get;
use Illuminate\Support\Str;

/**
 * The article editor shared by Lessons and Guides.
 *
 * Admins pick a block from a visual picker ("Add block" → Text, Step,
 * Photo, Audio, …) and only see that block's own fields. Content is still
 * stored in the flat shape the app renders — [{type: 'step', title: …}, …] —
 * so existing lessons keep working; this class converts to and from the
 * Filament Builder's [{type, data: {…}}] shape at the form boundary.
 *
 * The picker lists blocks in the order authors reach for them: writing,
 * then media, then Islamic texts, then interactive blocks.
 */
class ContentBlocks
{
    private const BOLD_HINT = 'Tip: put **double stars** around words to make them bold.';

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
            ->blockPickerWidth('3xl')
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
            // ── Writing ──────────────────────────────────────────────────
            Block::make('paragraph')
                ->label(fn (?array $state) => self::preview('Text', $state['text'] ?? null))
                ->icon('heroicon-o-bars-3-bottom-left')
                ->schema([
                    Textarea::make('text')->hiddenLabel()->placeholder('Write a paragraph…')->rows(4)->autosize()->required()->helperText(self::BOLD_HINT),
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
                    Textarea::make('text')->label('Instructions')->rows(3)->autosize()->required()->helperText(self::BOLD_HINT)->columnSpanFull(),
                    self::photo('image', $dir)->label('Picture (optional)')->columnSpanFull(),
                ])
                ->columns(2),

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

            Block::make('note')
                ->label(fn (?array $state) => self::preview('Tip', $state['text'] ?? null))
                ->icon('heroicon-o-light-bulb')
                ->schema([
                    TextInput::make('label')->label('Title')->default('Good to know')->maxLength(50),
                    Textarea::make('text')->hiddenLabel()->rows(3)->autosize()->required()->helperText(self::BOLD_HINT),
                ]),

            // ── Media ────────────────────────────────────────────────────
            Block::make('image')
                ->label(fn (?array $state) => self::preview('Photo', $state['caption'] ?? null))
                ->icon('heroicon-o-photo')
                ->schema([
                    self::photo('url', $dir)->hiddenLabel()->required(),
                    TextInput::make('caption')->placeholder('Caption (optional)')->maxLength(255),
                    TextInput::make('alt')
                        ->label('Describe the picture (optional)')
                        ->helperText('Read aloud to blind learners by their phone.')
                        ->maxLength(255),
                ]),

            Block::make('gallery')
                ->label(fn (?array $state) => self::preview('Photo gallery', $state['caption'] ?? null))
                ->icon('heroicon-o-rectangle-stack')
                ->schema([
                    self::photo('images', $dir)
                        ->hiddenLabel()
                        ->multiple()
                        ->reorderable()
                        ->appendFiles()
                        ->panelLayout('grid')
                        ->minFiles(2)
                        ->maxFiles(12)
                        ->required()
                        ->helperText('2–12 photos. Learners swipe through them; drag to change the order.'),
                    TextInput::make('caption')->placeholder('Caption (optional)')->maxLength(255),
                ]),

            Block::make('video')
                ->label(fn (?array $state) => self::preview('Video', $state['caption'] ?? null))
                ->icon('heroicon-o-play-circle')
                ->schema([
                    ToggleButtons::make('source')
                        ->hiddenLabel()
                        ->options(['upload' => 'Upload a short clip', 'youtube' => 'YouTube link'])
                        ->icons(['upload' => 'heroicon-m-arrow-up-tray', 'youtube' => 'heroicon-m-link'])
                        ->default('upload')
                        ->inline()
                        ->live()
                        ->columnSpanFull(),
                    MediaUpload::video('video_file', $dir)
                        ->hiddenLabel()
                        ->required(fn (Get $get) => $get('source') !== 'youtube')
                        ->visible(fn (Get $get) => $get('source') !== 'youtube')
                        ->columnSpanFull(),
                    TextInput::make('video_url')
                        ->label('YouTube link')
                        ->url()
                        ->placeholder('https://www.youtube.com/watch?v=…')
                        ->helperText('YouTube videos need an internet connection to watch.')
                        ->required(fn (Get $get) => $get('source') === 'youtube')
                        ->visible(fn (Get $get) => $get('source') === 'youtube')
                        ->columnSpanFull(),
                    self::photo('poster', $dir)
                        ->label('Thumbnail (optional)')
                        ->helperText('Uploaded clips get one automatically.')
                        ->columnSpanFull(),
                    TextInput::make('caption')->placeholder('Caption (optional)')->maxLength(255),
                    TextInput::make('duration')->placeholder('e.g. 4:32')->maxLength(20),
                ])
                ->columns(2),

            Block::make('audio')
                ->label(fn (?array $state) => self::preview('Audio', $state['title'] ?? null))
                ->icon('heroicon-o-speaker-wave')
                ->schema([
                    MediaUpload::audio('audio', $dir)->hiddenLabel()->required(),
                    TextInput::make('title')->placeholder('e.g. Listen: Surah Al-Fatiha')->maxLength(255),
                    Textarea::make('transcript')
                        ->label('Words of the recording (optional)')
                        ->helperText('Learners can open it under the player.')
                        ->rows(3)
                        ->autosize(),
                ]),

            // ── Islamic texts ────────────────────────────────────────────
            Block::make('arabic')
                ->label(fn (?array $state) => self::preview('Arabic / Dua', $state['translation'] ?? null))
                ->icon('heroicon-o-language')
                ->schema([
                    Textarea::make('arabic')->label('Arabic')->rows(2)->autosize()->required()->extraInputAttributes(['dir' => 'rtl', 'lang' => 'ar']),
                    Textarea::make('transliteration')->label('How to say it')->rows(2)->autosize(),
                    Textarea::make('translation')->label('Meaning')->rows(2)->autosize(),
                    TextInput::make('citation')->label('Source (optional)')->maxLength(255),
                    MediaUpload::audio('audio', $dir)->label('Recording of it being said (optional)'),
                ]),

            Block::make('quote')
                ->label(fn (?array $state) => self::preview('Qur\'an / Hadith', $state['citation'] ?? $state['text'] ?? null))
                ->icon('heroicon-o-chat-bubble-bottom-center-text')
                ->schema([
                    Textarea::make('text')->label('Quote')->rows(3)->autosize()->required(),
                    TextInput::make('citation')->label('Source')->placeholder('e.g. Qur\'an 5:6 or Sahih Muslim')->maxLength(255),
                ]),

            // ── Interactive ──────────────────────────────────────────────
            Block::make('flashcards')
                ->label(fn (?array $state) => self::preview('Flip cards', $state['title'] ?? null))
                ->icon('heroicon-o-arrow-path-rounded-square')
                ->schema([
                    TextInput::make('title')->placeholder('e.g. Words used in prayer (optional)')->maxLength(255),
                    Repeater::make('cards')
                        ->hiddenLabel()
                        ->helperText('Learners tap a card to see its back — great for Arabic words and their meaning.')
                        ->schema([
                            Textarea::make('front')->label('Front')->placeholder('e.g. اللهُ أَكْبَرُ')->rows(2)->autosize()->required(),
                            Textarea::make('back')->label('Back')->placeholder('e.g. Allah is the Greatest')->rows(2)->autosize()->required(),
                        ])
                        ->columns(2)
                        ->addActionLabel('Add card')
                        ->defaultItems(3)
                        ->minItems(1)
                        ->reorderableWithButtons(),
                ]),

            Block::make('accordion')
                ->label(fn (?array $state) => self::preview('Questions & answers', $state['title'] ?? null))
                ->icon('heroicon-o-chevron-up-down')
                ->schema([
                    TextInput::make('title')->placeholder('e.g. Common questions (optional)')->maxLength(255),
                    Repeater::make('items')
                        ->hiddenLabel()
                        ->helperText('Each one opens when tapped — good for FAQs and "what if…" situations.')
                        ->schema([
                            TextInput::make('title')->label('Question')->required()->maxLength(255),
                            Textarea::make('text')->label('Answer')->rows(3)->autosize()->required()->helperText(self::BOLD_HINT),
                        ])
                        ->addActionLabel('Add question')
                        ->defaultItems(2)
                        ->minItems(1)
                        ->reorderableWithButtons()
                        ->collapsible()
                        ->itemLabel(fn (array $state) => $state['title'] ?? null),
                ]),

            Block::make('check')
                ->label(fn (?array $state) => self::preview('Quick check', $state['question'] ?? null))
                ->icon('heroicon-o-check-badge')
                ->schema([
                    Textarea::make('question')
                        ->label('Question')
                        ->helperText('A practice question in the middle of the lesson. It doesn\'t count towards the quiz.')
                        ->rows(2)
                        ->autosize()
                        ->required(),
                    Repeater::make('options')
                        ->label('Answers')
                        ->simple(TextInput::make('text')->placeholder('Answer')->required()->maxLength(200))
                        ->minItems(2)
                        ->maxItems(4)
                        ->defaultItems(3)
                        ->reorderable(false)
                        ->addActionLabel('Add answer')
                        ->live(onBlur: true),
                    Radio::make('correct')
                        ->label('Which answer is correct?')
                        ->options(fn (Get $get) => self::answerOptions($get('options')))
                        ->required(),
                    Textarea::make('explanation')->label('Why (optional)')->rows(2)->autosize(),
                ]),

            // ── Other ────────────────────────────────────────────────────
            Block::make('file')
                ->label(fn (?array $state) => self::preview('PDF / document', $state['title'] ?? null))
                ->icon('heroicon-o-document-arrow-down')
                ->schema([
                    MediaUpload::document('file', $dir)->hiddenLabel()->storeFileNamesIn('file_name')->required(),
                    Hidden::make('file_name'),
                    TextInput::make('title')->placeholder('e.g. Prayer times chart')->required()->maxLength(255),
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
                    self::photo('image', $dir)->label('Picture (defaults to the cover image)'),
                ])
                ->columns(2),
        ];
    }

    /** Image upload for a block (resized to article width, stored as WebP). */
    private static function photo(string $name, string $dir): FileUpload
    {
        return ImageUpload::make($name, $dir, ImageUpload::CONTENT_WIDTH);
    }

    /** The typed answers as radio choices; inside the form each is a plain string. */
    public static function answerOptions(?array $options): array
    {
        return collect($options ?? [])
            ->values()
            ->map(fn ($row) => is_array($row) ? ($row['text'] ?? $row['answer'] ?? '') : (string) $row)
            ->mapWithKeys(fn (string $answer, int $i) => [$i => filled($answer) ? $answer : 'Answer '.($i + 1)])
            ->all();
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

            if ($block['type'] === 'video') {
                $data['source'] ??= filled($block['video_url'] ?? null) ? 'youtube' : 'upload';
            }

            // Uploads are held as [uuid => path] inside the form.
            foreach (ArticleContent::FILE_FIELDS as $field) {
                if (is_string($data[$field] ?? null) && $data[$field] !== '') {
                    $data[$field] = [(string) Str::uuid() => $data[$field]];
                }
            }
            foreach (ArticleContent::FILE_LIST_FIELDS as $field) {
                if (is_array($data[$field] ?? null)) {
                    $data[$field] = collect($data[$field])->mapWithKeys(fn ($path) => [(string) Str::uuid() => $path])->all();
                }
            }

            return ['type' => $block['type'], 'data' => $data];
        }, self::normalize($content));
    }
}
