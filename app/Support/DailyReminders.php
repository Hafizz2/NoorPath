<?php

namespace App\Support;

use App\Models\Lesson;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * "Today's reminder" on the home page: one short piece a day (the lesson's
 * opening story and its "try it today" action), taken in turn from the
 * journeys listed in config cms.daily_reminders.paths. Lessons with the same
 * order are interleaved across those journeys (lesson 1 of each, then 2…).
 *
 * Everyone sees the same reminder on the same day. The phone app gets the
 * whole list in its core package and picks the day itself, with the same
 * formula as indexFor(), so it works offline.
 */
class DailyReminders
{
    /** @return list<array{lesson_id:int, path_id:int, path_title:string, title:string, text:string, action:?string}> */
    public static function all(?string $locale = null): array
    {
        $locale ??= app()->getLocale();

        return Cache::remember('daily-reminders:'.$locale.':v'.ContentPackages::version(), 3600, fn () => self::build($locale));
    }

    public static function forDay(Carbon $day, ?string $locale = null): ?array
    {
        $all = self::all($locale);

        return $all ? $all[self::indexFor($day->format('Y-m-d'), count($all))] : null;
    }

    /** Days since 1970-01-01, wrapped to the list. The app does the same (mobile/src/content/reminders.ts). */
    public static function indexFor(string $ymd, int $count): int
    {
        return $count > 0 ? intdiv(Carbon::parse($ymd, 'UTC')->startOfDay()->timestamp, 86400) % $count : 0;
    }

    private static function build(string $locale): array
    {
        $slugs = config('cms.daily_reminders.paths', []);
        $labels = array_map(fn ($l) => mb_strtolower(trim($l)), config('cms.daily_reminders.action_labels', []));

        $lessons = Lesson::query()
            ->where('is_published', true)
            ->whereHas('level', fn ($q) => $q->where('is_published', true)
                ->whereHas('path', fn ($p) => $p->where('is_published', true)->whereIn('slug', $slugs)))
            ->with('level.path')
            ->get()
            ->sortBy([
                fn ($a, $b) => $a->level->order <=> $b->level->order,
                fn ($a, $b) => $a->order <=> $b->order,
                fn ($a, $b) => array_search($a->level->path->slug, $slugs) <=> array_search($b->level->path->slug, $slugs),
            ])
            ->values();

        return $lessons->map(function (Lesson $lesson) use ($locale, $labels) {
            $blocks = ArticleContent::normalize($lesson->getTranslation('content', $locale));
            $paragraphs = array_values(array_filter($blocks, fn ($b) => $b['type'] === 'paragraph' && filled($b['text'] ?? null)));
            $lead = collect($paragraphs)->first(fn ($b) => ! empty($b['lead'])) ?? ($paragraphs[0] ?? null);
            $action = collect($blocks)->first(fn ($b) => $b['type'] === 'note' && in_array(mb_strtolower(trim($b['label'] ?? '')), $labels, true));

            return $lead ? [
                'lesson_id' => $lesson->id,
                'path_id' => $lesson->level->path->id,
                'path_title' => $lesson->level->path->getTranslation('title', $locale),
                'title' => $lesson->getTranslation('title', $locale),
                'text' => self::plain($lead['text']),
                'action' => $action ? self::plain($action['text'] ?? '') : null,
            ] : null;
        })->filter()->values()->all();
    }

    /** Card text is plain: drop **bold** markers. */
    private static function plain(string $text): string
    {
        return trim(str_replace('**', '', $text));
    }
}
