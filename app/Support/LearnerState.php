<?php

namespace App\Support;

use App\Http\Resources\ChecklistItemResource;
use App\Http\Resources\CommentResource;
use App\Http\Resources\CommunityPostResource;
use App\Models\Badge;
use App\Models\ChecklistItem;
use App\Models\Popup;
use App\Models\Setting;
use App\Models\User;
use App\Models\UserChecklistLog;

/**
 * Everything about one learner that the phone app keeps on the device:
 * returned after login (GET /auth/me) and after every sync, so the phone can
 * replace its copy with the server's. Content itself (lessons, guides) comes
 * from the content packages, not from here.
 */
class LearnerState
{
    /** Daily-task days sent back: today and the days before it that sync may still change. */
    public const CHECKLIST_DAYS = 31;

    /** The account details the phone shows on the profile (and edits there). */
    public static function user(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'email_verified' => $user->hasVerifiedEmail(),
            'phone' => $user->phone,
            'city_id' => $user->city_id,
            // A city typed in under "Other" stays hidden until reviewed, so it isn't in the app's list.
            'city_name' => $user->city?->getTranslation('name', app()->getLocale()),
            'muslim_since' => $user->muslim_since?->toDateString(),
            'born_muslim' => (bool) $user->born_muslim,
            'locale' => $user->locale,
            'role' => $user->role,
            'profile_complete' => $user->hasCompletedProfile(),
        ];
    }

    public static function for(User $user): array
    {
        $user->refresh();
        $since = LocalDay::today()->subDays(self::CHECKLIST_DAYS - 1)->toDateString();

        return [
            'user' => self::user($user),
            // Parts of the app switched on or off in the admin.
            'features' => Setting::features(),
            'stats' => [
                'points_total' => (int) $user->points_total,
                'gems_total' => (int) $user->gems_total,
                'current_streak_days' => $user->currentStreak(),
                'longest_streak_days' => (int) $user->longest_streak_days,
                'last_activity_date' => $user->last_activity_date?->toDateString(),
            ],
            'progress' => $user->progress()->get(['lesson_id', 'completed_at', 'quiz_score_percent', 'quiz_passed', 'quiz_answers', 'updated_at'])
                ->map(fn ($p) => [
                    'lesson_id' => $p->lesson_id,
                    'completed_at' => $p->completed_at?->toIso8601String(),
                    'quiz_score_percent' => $p->quiz_score_percent,
                    'quiz_passed' => (bool) $p->quiz_passed,
                    'quiz_answers' => $p->quiz_answers,
                ])->values(),
            // Gifts and messages from the team (newest first), and pop-ups still to show.
            'notices' => self::notices($user),
            'popups' => Popup::pendingFor($user),
            'checklist_logs' => UserChecklistLog::where('user_id', $user->id)
                ->where('log_date', '>=', $since)
                ->orderBy('log_date')
                ->get(['checklist_item_id', 'log_date'])
                ->map(fn ($log) => ['item_id' => $log->checklist_item_id, 'date' => $log->log_date->toDateString()])
                ->values(),
            'habits' => ChecklistItemResource::collection(
                ChecklistItem::where('user_id', $user->id)->where('is_active', true)->orderBy('order')->orderBy('id')->get()
            )->resolve(),
            'badges' => [
                'earned' => $user->badges()->get()->map(fn ($b) => ['id' => $b->id, 'earned_at' => $b->pivot->earned_at])->values(),
                'total' => Badge::count(),
            ],
            'my_posts' => CommunityPostResource::collection(
                $user->communityPosts()->with('user')->withCount('likes')->latest()->take(50)->get()
            )->resolve(),
            'my_comments' => CommentResource::collection(
                $user->comments()->with('user')->latest()->take(50)->get()
            )->resolve(),
            'blocked_user_ids' => $user->blockedUserIds(),
            'server_time' => now()->toIso8601String(),
            'today' => LocalDay::today()->toDateString(),
            'timezone' => LocalDay::timezone(),
        ];
    }

    /** The learner's latest notices (gifts, messages), read or not. */
    public static function notices(User $user, int $limit = 30): array
    {
        return $user->notifications()->latest()->limit($limit)->get()
            ->filter(fn ($n) => in_array($n->data['kind'] ?? null, ['gift', 'message', 'badge'], true))
            ->map(fn ($n) => ['id' => $n->id, ...$n->data, 'read' => $n->read_at !== null, 'created_at' => $n->created_at?->toIso8601String()])
            ->values()
            ->all();
    }
}
