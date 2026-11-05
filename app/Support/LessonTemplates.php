<?php

namespace App\Support;

/**
 * Starting layouts for a new lesson, so an author fills in blanks instead
 * of facing an empty page. Text in [brackets] is a hint to replace; the
 * lesson editor's checklist warns while any is left.
 */
class LessonTemplates
{
    public const HINT_PATTERN = '/^\[[^\]]*\]$/u';

    /** @return array<string, array{label: string, description: string}> */
    public static function options(): array
    {
        return [
            'blank' => ['label' => 'Blank', 'description' => 'Start from an empty page.'],
            'how-to' => ['label' => 'Step-by-step how-to', 'description' => 'For practices like wudu or prayer: intro, numbered steps, a tip.'],
            'dua' => ['label' => 'Dua / Arabic lesson', 'description' => 'Arabic text with how to say it, its meaning and its source.'],
            'explainer' => ['label' => 'Explanation / story', 'description' => 'Intro, a few sections, a Qur\'an or hadith quote, key points.'],
        ];
    }

    public static function content(string $template): array
    {
        return match ($template) {
            'how-to' => [
                ['type' => 'paragraph', 'lead' => true, 'text' => '[Why this matters, in one or two sentences]'],
                ['type' => 'heading', 'text' => '[What you need before you start]'],
                ['type' => 'step', 'title' => '[First step]', 'text' => '[Explain the step simply]'],
                ['type' => 'step', 'title' => '[Second step]', 'text' => '[Explain the step simply]'],
                ['type' => 'step', 'title' => '[Third step]', 'text' => '[Explain the step simply]'],
                ['type' => 'note', 'label' => 'Good to know', 'text' => '[A common mistake or an easy tip]'],
            ],
            'dua' => [
                ['type' => 'paragraph', 'lead' => true, 'text' => '[When this dua is said]'],
                ['type' => 'arabic', 'arabic' => '[Arabic text]', 'transliteration' => '[How to say it]', 'translation' => '[Meaning]', 'citation' => ''],
                ['type' => 'note', 'label' => 'Good to know', 'text' => '[A tip for remembering it]'],
            ],
            'explainer' => [
                ['type' => 'paragraph', 'lead' => true, 'text' => '[Introduce the topic in one or two sentences]'],
                ['type' => 'heading', 'text' => '[First section]'],
                ['type' => 'paragraph', 'text' => '[Explain]'],
                ['type' => 'quote', 'text' => '[A verse or hadith]', 'citation' => '[Source]'],
                ['type' => 'heading', 'text' => '[Second section]'],
                ['type' => 'paragraph', 'text' => '[Explain]'],
                ['type' => 'list', 'items' => [['text' => '[Key point]'], ['text' => '[Key point]']]],
            ],
            default => [],
        };
    }

    /** True if any text in the blocks is still an untouched [hint]. */
    public static function hasHints(array $blocks): bool
    {
        $found = false;

        array_walk_recursive($blocks, function ($value) use (&$found) {
            $found = $found || (is_string($value) && preg_match(self::HINT_PATTERN, trim($value)));
        });

        return $found;
    }
}
