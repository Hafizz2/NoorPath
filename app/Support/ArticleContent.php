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
    public const FILE_FIELDS = ['image', 'url', 'poster'];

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
            foreach (self::FILE_FIELDS as $field) {
                if (isset($block[$field]) && is_string($block[$field])) {
                    $block[$field] = self::mediaUrl($block[$field]);
                }
            }

            if ($block['type'] === 'video') {
                $block['embed_url'] = self::youtubeEmbedUrl($block['video_url'] ?? null);
            }

            return $block;
        }, self::normalize($content));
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
