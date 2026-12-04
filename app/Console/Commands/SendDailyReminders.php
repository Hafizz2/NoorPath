<?php

namespace App\Console\Commands;

use App\Models\Lesson;
use App\Models\User;
use App\Notifications\DailyReminder;
use App\Notifications\StreakEnding;
use App\Support\LocalDay;
use Carbon\CarbonInterface;
use Illuminate\Console\Command;

/**
 * Runs every hour (routes/console.php). Learners whose reminder hour it is
 * — in Ethiopian time — and who haven't learned anything yet today get one
 * nudge: keep the streak, or come back to the next lesson. Never more than
 * one a day, and nothing for people who already did something today.
 */
class SendDailyReminders extends Command
{
    protected $signature = 'rihla:send-reminders {--hour= : Pretend it is this hour (0-23), for testing}';

    protected $description = 'Send the daily "come and learn" reminder to learners whose reminder time it is';

    /** The evening hour (Ethiopian time) for "your streak ends tonight". */
    public const STREAK_HOUR = 20;

    public function handle(): int
    {
        $today = LocalDay::today();
        $hour = $this->option('hour') !== null ? (int) $this->option('hour') : LocalDay::now()->hour;
        $sent = 0;

        User::query()
            ->whereNotIn('role', User::STAFF_ROLES)
            ->where('reminders_enabled', true)
            ->where('reminder_hour', $hour)
            ->whereHas('pushSubscriptions')
            ->where(fn ($q) => $q->whereNull('last_reminded_on')->orWhere('last_reminded_on', '<', $today))
            ->where(fn ($q) => $q->whereNull('last_activity_date')->orWhere('last_activity_date', '<', $today))
            ->with('pushSubscriptions')
            ->chunkById(200, function ($users) use ($today, &$sent) {
                foreach ($users as $user) {
                    app()->setLocale($user->locale ?: config('cms.default_locale'));
                    $next = Lesson::nextFor($user->id);

                    $user->notify(new DailyReminder(
                        streak: $user->currentStreak(),
                        nextLesson: $next?->getTranslation('title', app()->getLocale()),
                        url: $next ? route('lessons.show', $next) : route('home'),
                    ));

                    $user->forceFill(['last_reminded_on' => $today])->save();
                    $sent++;
                }
            });

        $this->info("Sent {$sent} reminders for {$hour}:00.");

        if ($hour === self::STREAK_HOUR) {
            $this->info('Sent '.$this->streakAlerts($today).' "streak ends tonight" alerts.');
        }

        return self::SUCCESS;
    }

    /** Learners with a streak of 2+ days who learned yesterday but not yet today. */
    private function streakAlerts(CarbonInterface $today): int
    {
        $sent = 0;

        User::query()
            ->whereNotIn('role', User::STAFF_ROLES)
            ->whereHas('pushSubscriptions')
            ->whereDate('last_activity_date', $today->copy()->subDay()->toDateString())
            ->where('current_streak_days', '>=', 2)
            ->with('pushSubscriptions')
            ->chunkById(200, function ($users) use (&$sent) {
                foreach ($users as $user) {
                    $user->notify(new StreakEnding($user->currentStreak()));
                    $sent++;
                }
            });

        return $sent;
    }
}
