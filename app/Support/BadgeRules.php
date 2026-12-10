<?php

namespace App\Support;

use App\Models\Lesson;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * The rules a badge can have (admin → Gamification → Badges). A rule is a
 * type and a number: {"type": "streak_days", "value": 7}. The same query
 * decides whether one learner has earned it and how many learners qualify,
 * so what the admin sees is exactly what the app awards.
 */
class BadgeRules
{
    /** type => [label in the admin, what the number means] */
    public const TYPES = [
        'lessons_completed' => ['Lessons finished', 'lessons'],
        'quizzes_passed' => ['Quizzes passed', 'quizzes'],
        'perfect_quizzes' => ['Quizzes with 100%', 'quizzes'],
        'paths_completed' => ['Journeys finished (every lesson)', 'journeys'],
        'streak_days' => ['Current streak reaches', 'days in a row'],
        'longest_streak_days' => ['Best streak ever reaches', 'days in a row'],
        'checklist_days' => ['Days with a daily task ticked', 'days'],
        'points_total' => ['Total points reach', 'points'],
        'gems_total' => ['Gems reach', 'gems'],
        'stories_shared' => ['Stories shared (approved)', 'stories'],
    ];

    public static function options(): array
    {
        return array_map(fn ($type) => $type[0], self::TYPES);
    }

    /** "Lessons finished: 10 lessons" — the rule in plain words. */
    public static function describe(?array $criteria): string
    {
        $type = self::TYPES[$criteria['type'] ?? ''] ?? null;

        return $type ? $type[0].': '.($criteria['value'] ?? '?').' '.$type[1] : 'No rule';
    }

    /** The learners who meet the rule right now. */
    public static function qualifying(?array $criteria): Builder
    {
        $value = (int) ($criteria['value'] ?? 0);
        $query = User::query()->whereNotIn('role', User::STAFF_ROLES);

        if ($value <= 0 || ! isset(self::TYPES[$criteria['type'] ?? ''])) {
            return $query->whereRaw('1 = 0');
        }

        return match ($criteria['type']) {
            'points_total' => $query->where('points_total', '>=', $value),
            'gems_total' => $query->where('gems_total', '>=', $value),
            'streak_days' => $query->where('current_streak_days', '>=', $value)
                ->whereDate('last_activity_date', '>=', LocalDay::today()->subDay()->toDateString()),
            'longest_streak_days' => $query->where('longest_streak_days', '>=', $value),
            'lessons_completed' => $query->whereHas('progress', fn ($q) => $q->whereNotNull('completed_at'), '>=', $value),
            'quizzes_passed' => $query->whereHas('progress', fn ($q) => $q->where('quiz_passed', true), '>=', $value),
            'perfect_quizzes' => $query->whereHas('progress', fn ($q) => $q->where('quiz_score_percent', 100), '>=', $value),
            'stories_shared' => $query->whereHas('communityPosts', fn ($q) => $q->where('status', 'approved'), '>=', $value),
            'checklist_days' => $query->whereRaw(
                '(select count(distinct log_date) from user_checklist_logs where user_checklist_logs.user_id = users.id) >= ?', [$value]
            ),
            'paths_completed' => $query->whereIn('id', self::usersWithFinishedPaths($value)),
        };
    }

    public static function met(User $user, ?array $criteria): bool
    {
        // This one is worked out per learner in PHP: only look at this learner's progress.
        if (($criteria['type'] ?? null) === 'paths_completed') {
            $value = (int) ($criteria['value'] ?? 0);

            return $value > 0 && ! in_array($user->role, User::STAFF_ROLES, true) && in_array($user->id, self::usersWithFinishedPaths($value, $user->id));
        }

        return self::qualifying($criteria)->whereKey($user->id)->exists();
    }

    /** Ids of learners who finished every published lesson of at least $count published journeys. */
    private static function usersWithFinishedPaths(int $count, ?int $userId = null): array
    {
        $lessonsByPath = Lesson::query()
            ->join('levels', 'levels.id', '=', 'lessons.level_id')
            ->join('paths', 'paths.id', '=', 'levels.path_id')
            ->where('lessons.is_published', true)->where('levels.is_published', true)->where('paths.is_published', true)
            ->get(['lessons.id', 'levels.path_id'])
            ->groupBy('path_id')
            ->map(fn ($lessons) => $lessons->pluck('id')->all());

        $finished = [];
        foreach ($lessonsByPath as $lessonIds) {
            DB::table('user_lesson_progress')
                ->whereIn('lesson_id', $lessonIds)->whereNotNull('completed_at')
                ->when($userId, fn ($q) => $q->where('user_id', $userId))
                ->groupBy('user_id')->havingRaw('count(distinct lesson_id) >= ?', [count($lessonIds)])
                ->pluck('user_id')
                ->each(function ($id) use (&$finished) {
                    $finished[$id] = ($finished[$id] ?? 0) + 1;
                });
        }

        return array_keys(array_filter($finished, fn ($paths) => $paths >= $count));
    }
}
