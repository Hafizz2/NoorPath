<?php

namespace App\Support;

use App\Models\ChecklistItem;
use App\Models\Guide;
use App\Models\Lesson;
use App\Models\Level;
use App\Models\Path;
use App\Models\SearchSynonym;
use Illuminate\Support\Facades\Cache;

/**
 * The smart-search index: every published lesson, guide and daily task, in
 * one language, as plain text split by article block. The phone downloads it
 * (and keeps it for offline use) and does the matching itself — see
 * pages/search. Rebuilt whenever content or the synonym list changes.
 *
 * Shape: { version, synonyms: [[term, …]], docs: [{ k: 'lesson'|'guide'|'task',
 *          id, title, sub, url, s: [[blockIndex|null, text], …] }] }
 */
class SearchIndex
{
    /** Models whose changes make the index stale. */
    public const SOURCES = [Lesson::class, Level::class, Path::class, Guide::class, ChecklistItem::class, SearchSynonym::class];

    /** Block fields that never hold readable text. */
    private const SKIP_FIELDS = ['type', 'image', 'url', 'poster', 'video_url', 'embed_url', 'number', 'lead', 'has_video', 'icon', 'style', 'variant',
        'audio', 'video_file', 'file', 'file_name', 'images', 'source', 'correct'];

    public static function for(string $locale): array
    {
        $version = Cache::get('search-index-version', 1);

        return Cache::rememberForever("search-index:{$locale}:{$version}", fn () => self::build($locale, $version));
    }

    public static function flush(): void
    {
        Cache::forever('search-index-version', Cache::get('search-index-version', 1) + 1);
    }

    private static function build(string $locale, int $version): array
    {
        $docs = [];

        $paths = Path::where('is_published', true)->with(['levels' => fn ($q) => $q->where('is_published', true)->orderBy('order'),
            'levels.lessons' => fn ($q) => $q->where('is_published', true)->orderBy('order')])->orderBy('order')->get();

        foreach ($paths as $path) {
            foreach ($path->levels as $level) {
                foreach ($level->lessons as $lesson) {
                    $docs[] = [
                        'k' => 'lesson',
                        'id' => $lesson->id,
                        'title' => (string) $lesson->getTranslation('title', $locale),
                        'sub' => $path->getTranslation('title', $locale).' · '.$level->getTranslation('title', $locale),
                        'url' => '/lessons/'.$lesson->id,
                        's' => self::sections($lesson->getTranslation('summary', $locale), $lesson->getTranslation('content', $locale)),
                    ];
                }
            }
        }

        foreach (Guide::published()->orderBy('order')->get() as $guide) {
            $docs[] = [
                'k' => 'guide',
                'id' => $guide->id,
                'title' => (string) $guide->getTranslation('title', $locale),
                'sub' => Guide::categories()[$guide->category] ?? (string) $guide->category,
                'url' => '/guides/'.$guide->slug,
                's' => self::sections($guide->getTranslation('summary', $locale), $guide->getTranslation('content', $locale)),
            ];
        }

        // Shared daily tasks only — people's own tasks are private.
        foreach (ChecklistItem::where('is_active', true)->whereNull('user_id')->orderBy('order')->get() as $item) {
            $docs[] = [
                'k' => 'task',
                'id' => $item->id,
                'title' => (string) $item->getTranslation('title', $locale),
                'sub' => '',
                'url' => '/checklist',
                's' => array_values(array_filter([[null, (string) $item->getTranslation('description', $locale)]], fn ($s) => $s[1] !== '')),
            ];
        }

        return [
            'version' => $locale.'-'.$version,
            'synonyms' => SearchSynonym::all()->pluck('terms')->filter()->values()->all(),
            'docs' => $docs,
        ];
    }

    /** Summary + one entry per article block that has text: [blockIndex, text]. */
    private static function sections(?string $summary, $content): array
    {
        $sections = filled($summary) ? [[null, trim($summary)]] : [];

        foreach (ArticleContent::normalize($content) as $index => $block) {
            $text = trim(preg_replace('/\s+/u', ' ', str_replace('**', '', implode(' ', self::strings($block)))));
            if ($text !== '') {
                $sections[] = [$index, $text];
            }
        }

        return $sections;
    }

    /** Every readable string in a block, however deeply nested (list items, steps, glossary words…). */
    private static function strings(array $block): array
    {
        $out = [];
        foreach ($block as $key => $value) {
            if (in_array($key, self::SKIP_FIELDS, true)) {
                continue;
            }
            if (is_array($value)) {
                array_push($out, ...self::strings($value));
            } elseif (is_string($value) && ! str_starts_with($value, 'http') && ! preg_match('/\.(png|jpe?g|webp|gif|svg|mp4)$/i', $value)) {
                $out[] = strip_tags($value);
            }
        }

        return $out;
    }
}
