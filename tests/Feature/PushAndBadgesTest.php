<?php

namespace Tests\Feature;

use App\Filament\Resources\BadgeResource;
use App\Models\Badge;
use App\Models\DeviceToken;
use App\Models\User;
use App\Notifications\Channels\AppPushChannel;
use App\Notifications\GiftReceived;
use App\Services\GamificationService;
use App\Support\BadgeRules;
use App\Support\LocalDay;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Push to the phone app (Expo → Firebase) and the badge rules set in the admin. */
class PushAndBadgesTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'ExponentPushToken[abc123]';

    public function test_a_phone_registers_and_gets_gifts_by_push(): void
    {
        Http::fake([AppPushChannel::ENDPOINT => Http::response(['data' => [['status' => 'ok', 'id' => 'x']]])]);
        $user = $this->user();

        $this->actingAs($user, 'sanctum')->postJson('/api/v1/push/devices', ['token' => 'not-a-token'])->assertUnprocessable();
        $this->actingAs($user, 'sanctum')->postJson('/api/v1/push/devices', ['token' => self::TOKEN, 'platform' => 'android'])->assertOk();

        $user->notify(new GiftReceived(50, 0, 'Well done'));

        Http::assertSent(fn ($request) => $request->url() === AppPushChannel::ENDPOINT
            && $request[0]['to'] === self::TOKEN
            && $request[0]['body'] === 'Well done'
            && $request[0]['data']['url'] === '/inbox'
            && $request[0]['channelId'] === 'messages');
    }

    public function test_a_phone_moves_to_whoever_signed_in_last_and_uninstalled_phones_are_forgotten(): void
    {
        $first = $this->user();
        $second = $this->user(['email' => 'second@example.com']);
        $this->actingAs($first, 'sanctum')->postJson('/api/v1/push/devices', ['token' => self::TOKEN])->assertOk();
        $this->actingAs($second, 'sanctum')->postJson('/api/v1/push/devices', ['token' => self::TOKEN])->assertOk();
        $this->assertSame($second->id, DeviceToken::firstWhere('token', self::TOKEN)->user_id);

        Http::fake([AppPushChannel::ENDPOINT => Http::response(['data' => [['status' => 'error', 'details' => ['error' => 'DeviceNotRegistered']]]])]);
        $second->notify(new GiftReceived(5, 0));
        $this->assertSame(0, DeviceToken::count());
    }

    public function test_signing_out_forgets_the_phone(): void
    {
        $user = $this->user();
        $this->actingAs($user, 'sanctum')->postJson('/api/v1/push/devices', ['token' => self::TOKEN]);
        $this->actingAs($user, 'sanctum')->deleteJson('/api/v1/push/devices', ['token' => self::TOKEN])->assertOk();
        $this->assertSame(0, DeviceToken::count());
    }

    public function test_web_links_open_the_right_app_screen(): void
    {
        $this->assertSame('/lesson/12', AppPushChannel::appPath('https://rihla.test/app/lessons/12'));
        $this->assertSame('/daily', AppPushChannel::appPath('https://rihla.test/app/checklist'));
        $this->assertSame('/inbox', AppPushChannel::appPath('https://rihla.test/app'));
    }

    public function test_badge_rules_award_badges_and_tell_the_learner(): void
    {
        Http::fake();
        $badge = Badge::create(['slug' => 'streak-3', 'icon' => 'flame', 'name' => ['en' => 'Three days', 'am' => 'ሦስት ቀን'], 'criteria' => ['type' => 'longest_streak_days', 'value' => 3]]);
        $user = $this->user(['current_streak_days' => 2, 'longest_streak_days' => 2, 'last_activity_date' => LocalDay::today()->subDay()]);

        $this->assertSame(0, BadgeRules::qualifying($badge->criteria)->count());

        // Reading a lesson (no points) still moves the streak, and the badge comes with it.
        app(GamificationService::class)->recordActivity($user);
        $this->assertTrue($user->badges()->whereKey($badge->id)->exists());
        $this->assertSame('badge', $user->notifications()->first()->data['kind']);
        $this->assertSame('Best streak ever reaches: 3 days in a row', BadgeRules::describe($badge->criteria));
    }

    public function test_the_admin_can_give_a_new_badge_to_everyone_who_already_qualifies(): void
    {
        Http::fake();
        $learner = $this->user(['points_total' => 500]);
        $this->user(['email' => 'low@example.com', 'points_total' => 10]);
        Badge::create(['slug' => 'five-hundred', 'icon' => 'star', 'name' => ['en' => '500'], 'criteria' => ['type' => 'points_total', 'value' => 500]]);

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        BadgeResource::awardEveryone();

        $this->assertTrue($learner->badges()->where('slug', 'five-hundred')->exists());
        $this->assertFalse(User::firstWhere('email', 'low@example.com')->badges()->where('slug', 'five-hundred')->exists());
    }

    public function test_every_rule_type_runs(): void
    {
        $this->user();
        foreach (array_keys(BadgeRules::TYPES) as $type) {
            $this->assertIsInt(BadgeRules::qualifying(['type' => $type, 'value' => 1])->count(), $type);
        }
    }

    private function user(array $attributes = []): User
    {
        return User::factory()->create(['phone' => '0911000000', 'city_id' => $this->cityId('Adama'), 'muslim_since' => today(), ...$attributes]);
    }
}
