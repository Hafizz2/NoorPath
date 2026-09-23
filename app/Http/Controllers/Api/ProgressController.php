<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BadgeResource;
use App\Models\Badge;
use App\Models\Lesson;
use Illuminate\Http\Request;

class ProgressController extends Controller
{
    public function summary(Request $request)
    {
        $user = $request->user();

        $starsEarned = $user->progress()
            ->whereNotNull('completed_at')
            ->get()
            ->sum(fn ($p) => $p->quiz_score_percent >= 90 ? 3 : ($p->quiz_score_percent >= 75 ? 2 : 1));

        return response()->json([
            'points_total' => $user->points_total,
            'gems_total' => $user->gems_total,
            'hearts_current' => $user->hearts_current,
            'hearts_max' => $user->hearts_max,
            'current_streak_days' => $user->current_streak_days,
            'longest_streak_days' => $user->longest_streak_days,
            'muslim_since' => $user->muslim_since,
            'prayer_reminders_enabled' => $user->prayer_reminders_enabled,
            'lessons_completed' => $user->progress()->whereNotNull('completed_at')->count(),
            'stars_earned' => $starsEarned,
            'badges_earned' => $user->badges()->count(),
            'badges_total' => \App\Models\Badge::count(),
        ]);
    }

    /** A wrong quiz answer costs one heart (floor 0); used by the sequential quiz screen. */
    public function loseHeart(Request $request)
    {
        $user = $request->user();
        $user->hearts_current = max(0, $user->hearts_current - 1);
        $user->save();

        return response()->json(['hearts_current' => $user->hearts_current]);
    }

    public function updateSettings(Request $request)
    {
        $data = $request->validate([
            'prayer_reminders_enabled' => ['required', 'boolean'],
        ]);

        $user = $request->user();
        $user->update($data);

        return response()->json(['prayer_reminders_enabled' => $user->prayer_reminders_enabled]);
    }

    /**
     * The next lesson the user should continue with: the first published,
     * not-yet-completed lesson in Path/Level/Lesson order. Powers the
     * "Continue learning" card on the home page.
     */
    public function continueLesson(Request $request)
    {
        $userId = $request->user()->id;

        $lesson = Lesson::query()
            ->where('lessons.is_published', true)
            ->whereDoesntHave('progress', fn ($q) => $q->where('user_id', $userId)->whereNotNull('completed_at'))
            ->whereHas('level', fn ($q) => $q->where('is_published', true)->whereHas('path', fn ($q) => $q->where('is_published', true)))
            ->with(['level.path'])
            ->join('levels', 'levels.id', '=', 'lessons.level_id')
            ->join('paths', 'paths.id', '=', 'levels.path_id')
            ->orderBy('paths.order')
            ->orderBy('levels.order')
            ->orderBy('lessons.order')
            ->select('lessons.*')
            ->first();

        if (! $lesson) {
            return response()->json(['data' => null]);
        }

        $pathLessonIds = Lesson::query()
            ->join('levels', 'levels.id', '=', 'lessons.level_id')
            ->where('levels.path_id', $lesson->level->path_id)
            ->where('lessons.is_published', true)
            ->where('levels.is_published', true)
            ->orderBy('levels.order')
            ->orderBy('lessons.order')
            ->pluck('lessons.id');

        $position = $pathLessonIds->search($lesson->id);
        $total = $pathLessonIds->count();

        return response()->json(['data' => [
            'id' => $lesson->id,
            'title' => $lesson->getTranslation('title', app()->getLocale()),
            'summary' => $lesson->getTranslation('summary', app()->getLocale()),
            'cover_image_url' => $lesson->cover_image_url,
            'points' => $lesson->points,
            'path_title' => $lesson->level->path->getTranslation('title', app()->getLocale()),
            'level_title' => $lesson->level->getTranslation('title', app()->getLocale()),
            'progress_label' => $total > 0 ? ($position + 1).' / '.$total : null,
            'progress_percent' => $total > 0 ? (int) round((($position + 1) / $total) * 100) : 0,
        ]]);
    }

    public function badges(Request $request)
    {
        $user = $request->user();
        $earnedIds = $user->badges()->pluck('badges.id')->all();

        $earned = $user->badges()->get();
        $locked = Badge::query()->whereNotIn('id', $earnedIds)->get();

        return response()->json([
            'earned' => BadgeResource::collection($earned),
            'locked' => BadgeResource::collection($locked),
        ]);
    }
}
