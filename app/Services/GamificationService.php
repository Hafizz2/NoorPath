<?php

namespace App\Services;

use App\Models\Badge;
use App\Models\User;
use App\Support\LocalDay;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class GamificationService
{
    /**
     * Award points to a user, log the ledger entry, refresh their streak,
     * and check whether any new badges have been earned as a result.
     */
    public function awardPoints(User $user, int $points, string $sourceType, ?int $sourceId = null, ?string $description = null, ?CarbonInterface $day = null): void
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

        $this->recordActivity($user, $day);
        $this->checkBadges($user->refresh());
    }

    /**
     * Take back what awardPoints gave (an un-ticked daily task): points and
     * the gems that came with them, never below zero.
     */
    public function revokePoints(User $user, int $points, string $sourceType, ?int $sourceId = null, ?string $description = null): void
    {
        DB::transaction(function () use ($user, $points, $sourceType, $sourceId, $description) {
            $user->pointsLedger()->create([
                'points' => -$points,
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'description' => $description,
            ]);

            $user->points_total = max(0, $user->points_total - $points);
            $user->gems_total = max(0, $user->gems_total - max(1, intdiv($points, 2)));
            $user->save();
        });
    }

    /**
     * A gift from the team (admin → user): gems and/or points, recorded in
     * the ledger with the reason (the admin action also notifies the learner).
     */
    public function gift(User $user, int $gems, int $points, string $reason, ?User $from = null): void
    {
        DB::transaction(function () use ($user, $gems, $points, $reason, $from) {
            $user->pointsLedger()->create([
                'points' => $points,
                'source_type' => 'gift',
                'source_id' => $from?->id,
                'description' => trim("Gift: {$gems} gems. {$reason}"),
            ]);

            $user->points_total += $points;
            $user->gems_total += $gems;
            $user->save();
        });

        $this->checkBadges($user->refresh());
    }

    /**
     * Update the user's streak based on today's activity. Called whenever
     * a lesson, quiz, or checklist item is completed. A streak continues
     * if the user was also active yesterday, resets to 1 if there was a
     * gap, and is left untouched if they already logged activity today.
     *
     * $day: the learner's day the action happened on, for actions made offline
     * and synced later (in order, oldest first). An action from a day before
     * the last recorded one doesn't change the streak.
     */
    public function recordActivity(User $user, ?CarbonInterface $day = null): void
    {
        $today = $day ? LocalDay::parse($day->toDateString()) : LocalDay::today();
        $last = $user->last_activity_date?->toDateString();

        if ($last !== null && $last >= $today->toDateString()) {
            return;
        }

        $newStreak = $last === $today->copy()->subDay()->toDateString()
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
