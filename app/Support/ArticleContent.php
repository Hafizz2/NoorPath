<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * Lesson and Guide articles are stored as a flat list of blocks
 * ([{type: 'step', title: …}, …]) and rendered by the same template.
 */
class ArticleContent
{
    /** Block fields that hold an uploaded file path. */
    public const FILE_FIELDS = ['image', 'url', 'poster', 'audio', 'video_file', 'file'];

    /** Block fields that hold a list of uploaded file paths (a gallery). */
    public const FILE_LIST_FIELDS = ['images'];

    /** Repeater lists inside a block, stored as plain lists. */
    private const LIST_FIELDS = ['cards', 'items', 'options'];

    /**
     * Any stored/raw shape → the flat list the app renders: Builder items
     * are unwrapped, file fields reduced to their stored path, list items
     * made uniform, and steps numbered in reading order.
     */
    public static function normalize($content): array
    {
        if (! is_array($content)) {
            return [];
        }

        $blocks = [];
        $stepNumber = 0;

        foreach ($content as $item) {
            // "next" blocks were hand-typed teasers; the app now shows the real next lesson.
            if (! is_array($item) || blank($item['type'] ?? null) || $item['type'] === 'next') {
                continue;
            }

            $block = is_array($item['data'] ?? null)
                ? ['type' => $item['type'], ...$item['data']]
                : $item;

            foreach (self::FILE_FIELDS as $field) {
                if (is_array($block[$field] ?? null)) {
                    $path = collect($block[$field])->first(fn ($value) => is_string($value));
                    $block[$field] = $path;
                }
            }

            foreach (self::FILE_LIST_FIELDS as $field) {
                if (is_array($block[$field] ?? null)) {
                    $block[$field] = collect($block[$field])->filter(fn ($value) => is_string($value) && $value !== '')->values()->all();
                }
            }

            // The upload field keeps {path: original name}; only the name is needed.
            if (is_array($block['file_name'] ?? null)) {
                $block['file_name'] = collect($block['file_name'])->first(fn ($value) => is_string($value));
            }

            foreach (self::LIST_FIELDS as $field) {
                if (is_array($block[$field] ?? null)) {
                    $block[$field] = array_values($block[$field]);
                }
            }

            if (isset($block['correct'])) {
                $block['correct'] = (int) $block['correct'];
            }

            if ($block['type'] === 'list') {
                $block['items'] = collect($block['items'] ?? [])
                    ->map(fn ($listItem) => is_array($listItem) ? $listItem : ['text' => (string) $listItem])
                    ->values()
                    ->all();
            }

            if ($block['type'] === 'step') {
                $block['number'] = ++$stepNumber;
            }

            $blocks[] = $block;
        }

        return $blocks;
    }

    /** Normalized blocks with media paths turned into absolute URLs, for the API. */
    public static function forApi($content): array
    {
        return array_map(function (array $block) {
            $stored = $block;

            foreach (self::FILE_FIELDS as $field) {
                if (isset($block[$field]) && is_string($block[$field])) {
                    $block[$field] = self::mediaUrl($block[$field]);
                }
            }

            foreach (self::FILE_LIST_FIELDS as $field) {
                if (is_array($block[$field] ?? null)) {
                    $block[$field] = array_map(fn (string $path) => self::mediaUrl($path), $block[$field]);
                }
            }

            if ($block['type'] === 'video') {
                $uploaded = ($block['source'] ?? null) !== 'youtube' && filled($stored['video_file'] ?? null);
                $block['embed_url'] = $uploaded ? null : self::youtubeEmbedUrl($block['video_url'] ?? null);

                if (! $uploaded) {
                    unset($block['video_file']);
                } elseif (blank($block['poster'] ?? null) && MediaOptimizer::hasAutoPoster($stored['video_file'])) {
                    $block['poster'] = self::mediaUrl(MediaOptimizer::posterPath($stored['video_file']));
                }
            }

            if ($block['type'] === 'file' && filled($stored['file'] ?? null) && self::isUpload($stored['file'])) {
                $block['file_size'] = rescue(fn () => Storage::disk('public')->size($stored['file']), null, false);
            }

            return $block;
        }, self::normalize($content));
    }

    private static function isUpload(string $path): bool
    {
        return ! str_starts_with($path, 'http') && ! str_starts_with($path, 'images/');
    }

    /** Uploaded path → public URL; bundled assets and absolute URLs pass through. */
    public static function mediaUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        if (str_starts_with($path, 'http')) {
            return $path;
        }

        if (str_starts_with($path, 'images/')) {
            return asset($path);
        }

        return Storage::disk('public')->url($path);
    }

    public static function youtubeEmbedUrl(?string $url): ?string
    {
        if (! $url || ! preg_match('~(?:youtu\.be/|youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/))([\w-]{11})~', $url, $m)) {
            return null;
        }

        return 'https://www.youtube-nocookie.com/embed/'.$m[1];
    }
}
