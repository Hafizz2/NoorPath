<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\DeviceToken;
use App\Models\Popup;
use App\Models\User;
use App\Notifications\Channels\AppPushChannel;
use App\Support\LocalDay;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Reminders, "streak ends tonight" and announcements reach the phone app as push; pop-up dates are Ethiopian time. */
class PushRemindersTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'ExponentPushToken[abc123]';

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake([AppPushChannel::ENDPOINT => Http::response(['data' => [['status' => 'ok', 'id' => 'x']]])]);
    }

    public function test_the_phone_shares_its_reminder_hour_and_gets_the_daily_reminder_by_push(): void
    {
        $user = $this->phoneUser();
        $this->actingAs($user, 'sanctum')->postJson('/api/v1/me/reminders', ['enabled' => true, 'hour' => 19])->assertOk();

        $this->artisan('rihla:send-reminders', ['--hour' => 19])->assertSuccessful();

        Http::assertSent(fn ($request) => $request[0]['to'] === self::TOKEN
            && $request[0]['channelId'] === 'reminders'
            && $request[0]['data']['tag'] === 'daily-reminder');
        $this->assertNotNull($user->fresh()->last_reminded_on);
    }

    public function test_streak_ending_reaches_the_phone(): void
    {
        $this->phoneUser([
            'current_streak_days' => 5,
            'longest_streak_days' => 5,
            'last_activity_date' => LocalDay::today()->subDay()->toDateString(),
        ]);

        $this->artisan('rihla:send-reminders', ['--hour' => 20])->assertSuccessful();

        Http::assertSent(fn ($request) => $request[0]['data']['tag'] === 'streak-ending' && $request[0]['channelId'] === 'reminders');
    }

    public function test_an_announcement_is_pushed_once_when_published(): void
    {
        $this->phoneUser();
        $announcement = Announcement::create([
            'title' => ['am' => 'ዜና', 'en' => 'News'], 'body' => ['am' => 'ጽሑፍ', 'en' => 'Text'],
            'is_published' => true, 'published_at' => now()->subMinute(), 'push_requested' => true,
        ]);
        $later = Announcement::create([
            'title' => ['en' => 'Later'], 'body' => ['en' => 'Soon'],
            'is_published' => true, 'published_at' => now()->addDay(), 'push_requested' => true,
        ]);

        $this->assertSame(1, $announcement->sendPush());
        $this->assertSame(0, $announcement->fresh()->sendPush(), 'sent only once');
        $this->assertSame(0, $later->sendPush(), 'not before it is published');
        $this->artisan('rihla:send-announcements')->assertSuccessful();

        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request[0]['data']['url'] === '/' && $request[0]['data']['tag'] === 'announcement-'.$announcement->id);
        $this->assertNotNull($announcement->fresh()->pushed_at);
        $this->assertNull($later->fresh()->pushed_at);
    }

    public function test_announcements_not_marked_for_push_are_not_sent(): void
    {
        $this->phoneUser();
        Announcement::create(['title' => ['en' => 'Quiet'], 'body' => ['en' => 'x'], 'is_published' => true, 'published_at' => now()->subHour()]);

        $this->artisan('rihla:send-announcements')->assertSuccessful();

        Http::assertNothingSent();
    }

    public function test_a_popup_starting_now_in_ethiopian_time_shows_now(): void
    {
        $user = $this->phoneUser();
        // What the admin form stores for "now" typed in Ethiopian time (UTC+3) after the fix: UTC.
        $popup = Popup::create(['title' => ['en' => 'Hi'], 'body' => ['en' => 'Hello'], 'is_active' => true,
            'starts_at' => now()->subMinute(), 'ends_at' => now()->addDay()]);

        $this->actingAs($user, 'sanctum')->getJson('/api/v1/popups')->assertOk()->assertJsonPath('data.0.id', $popup->id);

        // The old bug: Ethiopian wall-clock time saved as if it were UTC → hidden for 3 hours.
        $popup->update(['starts_at' => LocalDay::now()->subMinute()->format('Y-m-d H:i:s')]);
        $this->actingAs($user, 'sanctum')->getJson('/api/v1/popups')->assertOk()->assertJsonCount(0, 'data');
    }

    private function phoneUser(array $attributes = []): User
    {
        $user = User::factory()->create(['phone' => '0911000000', 'city_id' => $this->cityId('Adama'), 'muslim_since' => today(), ...$attributes]);
        DeviceToken::create(['user_id' => $user->id, 'token' => self::TOKEN, 'platform' => 'android']);

        return $user;
    }
}
