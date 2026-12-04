<?php

namespace Tests\Feature;

use App\Filament\Resources\UserResource\Pages\ListUsers;
use App\Filament\Resources\UserResource\Pages\ViewUser;
use App\Models\ChecklistItem;
use App\Models\City;
use App\Models\Mentor;
use App\Models\Path;
use App\Models\PushSubscription;
use App\Models\User;
use App\Notifications\DailyReminder;
use App\Notifications\GiftReceived;
use App\Services\GamificationService;
use App\Support\AppAssets;
use App\Support\LocalDay;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class EngagementTest extends TestCase
{
    use RefreshDatabase;

    private function learner(array $attributes = []): User
    {
        $city = City::firstOrCreate(['name->am' => 'አዳማ'], ['name' => ['am' => 'አዳማ']]);

        return User::factory()->create(['phone' => '0911', 'city_id' => $city->id, 'muslim_since' => today(), ...$attributes]);
    }

    private function subscribe(User $user): void
    {
        PushSubscription::create([
            'user_id' => $user->id, 'endpoint' => 'https://push.example/'.$user->id, 'endpoint_hash' => PushSubscription::hashOf('https://push.example/'.$user->id),
            'public_key' => 'key', 'auth_token' => 'auth',
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    // ── Mentors ─────────────────────────────────────────────────────────

    public function test_mentors_have_a_telegram_link_however_the_username_was_pasted(): void
    {
        \App\Models\Setting::put('mentors_enabled', true);
        $city = City::create(['name' => ['am' => 'አዳማ']]);
        $mentor = Mentor::create(['name' => 'Abdu', 'phone' => '0911', 'city_id' => $city->id, 'telegram' => 'https://t.me/@abdu_mentor']);

        $this->assertSame('abdu_mentor', $mentor->telegram);

        $this->actingAs($this->learner())->getJson('/api/v1/mentors')
            ->assertJsonPath('data.0.telegram_url', 'https://t.me/abdu_mentor');
    }

    // ── Gamification ────────────────────────────────────────────────────

    public function test_a_missed_day_shows_a_zero_streak_and_days_follow_ethiopian_time(): void
    {
        $user = $this->learner(['current_streak_days' => 5, 'last_activity_date' => today()->subDays(3)]);
        $this->assertSame(0, $user->currentStreak()); // was still showing 5

        // 22:30 UTC is 01:30 the next morning in Addis Ababa: that's a new day.
        Carbon::setTestNow(Carbon::parse('2026-11-10 22:30:00', 'UTC'));
        $user = $this->learner(['current_streak_days' => 2, 'last_activity_date' => '2026-11-10']);
        app(GamificationService::class)->recordActivity($user);

        $this->assertSame(3, $user->fresh()->current_streak_days);
        $this->assertSame('2026-11-11', $user->fresh()->last_activity_date->toDateString());
    }

    public function test_ticking_and_unticking_a_task_does_not_make_gems(): void
    {
        $user = $this->learner();
        $item = ChecklistItem::create(['slug' => 'fajr', 'title' => ['am' => 'ፈጅር'], 'points' => 10, 'is_active' => true]);

        $this->actingAs($user);
        for ($i = 0; $i < 3; $i++) {
            $this->postJson("/api/v1/checklist/{$item->id}/toggle")->assertOk(); // tick
            $this->postJson("/api/v1/checklist/{$item->id}/toggle")->assertOk(); // untick
        }

        $this->assertSame(0, $user->fresh()->gems_total);
        $this->assertSame(0, $user->fresh()->points_total);
    }

    public function test_learners_cannot_tick_someone_elses_habit_or_make_endless_habits(): void
    {
        $other = $this->learner();
        $theirs = ChecklistItem::create(['slug' => 'x', 'title' => ['am' => 'የሌላ'], 'points' => 5, 'is_active' => true, 'is_custom' => true, 'user_id' => $other->id]);

        $this->actingAs($this->learner());
        $this->postJson("/api/v1/checklist/{$theirs->id}/toggle")->assertNotFound();

        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/v1/checklist', ['title' => 'Habit '.$i])->assertCreated();
        }
        $this->postJson('/api/v1/checklist', ['title' => 'One too many'])->assertStatus(422);
    }

    // ── Gifts and notices ───────────────────────────────────────────────

    public function test_an_admin_gives_a_gift_and_the_learner_sees_it_on_the_home_screen(): void
    {
        $learner = $this->learner(['gems_total' => 10]);
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        Livewire::test(ViewUser::class, ['record' => $learner->getRouteKey()])
            ->assertSee('Current streak')
            ->callAction('gift', ['gems' => 100, 'points' => 20, 'message' => 'ማሻአላህ!'])
            ->assertHasNoActionErrors();

        $learner->refresh();
        $this->assertSame(110, $learner->gems_total);
        $this->assertSame(20, $learner->points_total);
        $this->assertDatabaseHas('points_ledger', ['user_id' => $learner->id, 'source_type' => 'gift', 'points' => 20]);

        $notice = $this->actingAs($learner)->getJson('/api/v1/me/notices')->assertOk()->json('data.0');
        $this->assertSame('gift', $notice['kind']);
        $this->assertSame('ማሻአላህ!', $notice['body']);

        $this->postJson('/api/v1/me/notices/'.$notice['id'].'/read')->assertNoContent();
        $this->getJson('/api/v1/me/notices')->assertJsonCount(0, 'data');
    }

    public function test_admins_can_find_and_reward_their_most_active_learners(): void
    {
        Notification::fake();
        $active = $this->learner(['name' => 'Active One', 'current_streak_days' => 9, 'last_activity_date' => today()]);
        $this->learner(['name' => 'Gone Away', 'last_activity_date' => today()->subDays(30)]);
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        Livewire::test(ListUsers::class)
            ->filterTable('streak_week')
            ->assertCanSeeTableRecords([$active])
            ->assertCountTableRecords(1)
            ->callTableBulkAction('gift', [$active], ['gems' => 30, 'points' => 0])
            ->assertHasNoTableBulkActionErrors();

        Notification::assertSentTo($active, GiftReceived::class);
    }

    // ── Daily reminders ─────────────────────────────────────────────────

    public function test_phones_register_for_notifications_and_learners_pick_a_time(): void
    {
        $user = $this->learner();
        $this->actingAs($user);

        $this->postJson('/api/v1/push/subscribe', ['endpoint' => 'https://fcm.googleapis.com/fcm/send/abc', 'keys' => ['p256dh' => 'p', 'auth' => 'a']])->assertOk();
        $this->postJson('/api/v1/me/reminders', ['enabled' => true, 'hour' => 7])->assertJsonPath('hour', 7);

        $this->assertSame(1, $user->pushSubscriptions()->count());
        $this->assertSame(7, $user->fresh()->reminder_hour);

        $this->postJson('/api/v1/push/unsubscribe', ['endpoint' => 'https://fcm.googleapis.com/fcm/send/abc'])->assertOk();
        $this->assertSame(0, $user->pushSubscriptions()->count());
    }

    public function test_reminders_go_once_a_day_only_to_learners_who_have_not_learned_yet(): void
    {
        Notification::fake();
        $path = Path::create(['slug' => 'p', 'title' => ['am' => 'ጉዞ'], 'order' => 1]);
        $level = $path->levels()->create(['slug' => 'l', 'title' => ['am' => 'ደረጃ'], 'order' => 1]);
        $level->lessons()->create(['slug' => 'x', 'title' => ['am' => 'ውዱእ'], 'order' => 1]);

        $onStreak = $this->learner(['current_streak_days' => 4, 'last_activity_date' => LocalDay::today()->subDay(), 'reminder_hour' => 19]);
        $alreadyLearned = $this->learner(['last_activity_date' => LocalDay::today(), 'reminder_hour' => 19]);
        $otherHour = $this->learner(['reminder_hour' => 8]);
        $noPhone = $this->learner(['reminder_hour' => 19]);
        foreach ([$onStreak, $alreadyLearned, $otherHour] as $user) {
            $this->subscribe($user);
        }

        $this->artisan('rihla:send-reminders', ['--hour' => 19])->assertSuccessful();
        $this->artisan('rihla:send-reminders', ['--hour' => 19])->assertSuccessful(); // never twice a day

        Notification::assertSentToTimes($onStreak, DailyReminder::class, 1);
        Notification::assertSentTo($onStreak, DailyReminder::class, fn (DailyReminder $n) => $n->streak === 4);
        Notification::assertNotSentTo([$alreadyLearned, $otherHour, $noPhone], DailyReminder::class);
    }

    public function test_reminder_text_is_in_the_learners_language(): void
    {
        $reminder = new DailyReminder(streak: 4);
        $push = $reminder->toWebPush(new User(['locale' => 'am']));

        $this->assertSame(__('Keep your :count-day streak!', ['count' => 4], 'am'), $push['title']);
        $this->assertStringContainsString('4', $push['title']);
    }

    // ── Security ────────────────────────────────────────────────────────

    public function test_shared_styles_scripts_and_text_are_cached_files_not_repeated_in_every_page(): void
    {
        $page = $this->get('/app/login')->assertOk();
        $html = $page->getContent();

        $this->assertStringNotContainsString('--np-bg:', $html);   // the styles aren't inline any more
        $this->assertStringNotContainsString('NOOR_LINES =', $html); // nor the UI text
        $this->assertLessThan(80 * 1024, strlen($html));

        foreach (['app.css' => 'text/css', 'app.js' => 'application/javascript'] as $asset => $type) {
            $url = AppAssets::url($asset);
            $this->assertStringContainsString(e($url), $html);
            $this->get($url)->assertOk()
                ->assertHeader('Content-Type', $type.'; charset=UTF-8')
                ->assertHeader('Cache-Control', 'immutable, max-age=31536000, public');
        }

        $lang = $this->get(AppAssets::url('lang', 'am'))->assertOk();
        $this->assertStringContainsString('const NOOR_LINES', $lang->getContent());
        $this->assertStringContainsString('ማስታወሻ', $lang->getContent());

        // An outdated version isn't kept, and only real languages exist.
        $this->get('/assets/app.js?v=old')->assertHeader('Cache-Control', 'no-cache, private');
        $this->get('/assets/lang/xx.js')->assertNotFound();
    }

    public function test_pages_send_browser_security_headers(): void
    {
        $this->get('/app/login')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }
}
