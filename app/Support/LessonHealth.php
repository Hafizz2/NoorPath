<?php

namespace App\Support;

use App\Models\Lesson;

/**
 * What a lesson still needs before learners should see it — shown as chips
 * in the Course Builder and as the checklist beside the lesson editor.
 */
class LessonHealth
{
    /** Fewer questions than this and the quiz feels like a formality. */
    public const MIN_QUESTIONS = 3;

    /**
     * @return array{blocks: int, questions: int, languages: array<string, bool>, hints: bool, ready: bool, issues: list<string>}
     */
    public static function check(Lesson $lesson): array
    {
        $questions = $lesson->questions_count ?? $lesson->questions()->count();
        $default = config('cms.default_locale');

        $languages = [];
        foreach (config('cms.locales') as $locale) {
            $languages[$locale] = filled($lesson->getTranslation('title', $locale, false))
                && count(ArticleContent::normalize($lesson->getTranslation('content', $locale, false))) > 0;
        }

        $blocks = ArticleContent::normalize($lesson->getTranslation('content', $default));
        $hints = LessonTemplates::hasHints($blocks);

        $issues = [];
        if ($blocks === []) {
            $issues[] = 'Add some content';
        }
        if ($hints) {
            $issues[] = 'Replace the [hint] text from the template';
        }
        if ($questions === 0) {
            $issues[] = 'Add quiz questions';
        } elseif ($questions < self::MIN_QUESTIONS) {
            $issues[] = 'Add at least '.self::MIN_QUESTIONS.' quiz questions';
        }
        foreach ($languages as $locale => $done) {
            if (! $done) {
                $issues[] = 'Translate into '.Languages::name($locale);
            }
        }

        return [
            'blocks' => count($blocks),
            'questions' => $questions,
            'languages' => $languages,
            'hints' => $hints,
            // Missing translations fall back to the default language, so they don't block publishing.
            'ready' => $blocks !== [] && ! $hints && $questions > 0 && ($languages[$default] ?? false),
            'issues' => $issues,
        ];
    }
}
