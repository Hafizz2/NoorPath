<?php

namespace App\Services;

use App\Models\Badge;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class GamificationService
{
    /**
     * Award points to a user, log the ledger entry, refresh their streak,
     * and check whether any new badges have been earned as a result.
     */
    public function awardPoints(User $user, int $points, string $sourceType, ?int $sourceId = null, ?string $description = null): void
    {
        DB::transaction(function () use ($user, $points, $sourceType, $sourceId, $description) {
            $user->pointsLedger()->create([
                'points' => $points,
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'description' => $description,
            ]);

            $user->increment('points_total', $points);
            $user->increment('gems_total', max(1, intdiv($points, 2)));
        });

        $this->recordActivity($user);
        $this->checkBadges($user->refresh());
    }

    /**
     * Update the user's streak based on today's activity. Called whenever
     * a lesson, quiz, or checklist item is completed. A streak continues
     * if the user was also active yesterday, resets to 1 if there was a
     * gap, and is left untouched if they already logged activity today.
     */
    public function recordActivity(User $user): void
    {
        $today = Carbon::today();
        $last = $user->last_activity_date ? Carbon::parse($user->last_activity_date) : null;

        if ($last !== null && $last->isSameDay($today)) {
            return;
        }

        $newStreak = ($last !== null && $last->isSameDay($today->copy()->subDay()))
            ? $user->current_streak_days + 1
            : 1;

        // Direct attribute assignment (not update()) since these are server-computed
        // columns intentionally kept out of $fillable to prevent client tampering.
        $user->current_streak_days = $newStreak;
        $user->longest_streak_days = max($newStreak, $user->longest_streak_days);
        $user->last_activity_date = $today;
        $user->save();
    }

    /**
     * Evaluate every badge's criteria against the user's current stats and
     * award any that newly qualify. Criteria shapes supported:
     * {"type":"points_total","value":N}, {"type":"streak_days","value":N},
     * {"type":"lessons_completed","value":N}, {"type":"checklist_days","value":N}.
     */
    public function checkBadges(User $user): void
    {
        $earnedBadgeIds = $user->badges()->pluck('badges.id')->all();

        Badge::query()
            ->whereNotIn('id', $earnedBadgeIds)
            ->get()
            ->each(function (Badge $badge) use ($user) {
                if ($this->meetsCriteria($user, $badge->criteria)) {
                    $user->badges()->attach($badge->id, ['earned_at' => now()]);
                }
            });
    }

    private function meetsCriteria(User $user, array $criteria): bool
    {
        $value = $criteria['value'] ?? null;

        if ($value === null) {
            return false;
        }

        return match ($criteria['type'] ?? null) {
            'points_total' => $user->points_total >= $value,
            'streak_days' => $user->current_streak_days >= $value,
            'lessons_completed' => $user->progress()->whereNotNull('completed_at')->count() >= $value,
            'checklist_days' => $user->checklistLogs()->distinct('log_date')->count('log_date') >= $value,
            default => false,
        };
    }
}
