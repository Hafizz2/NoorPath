<?php

namespace Tests\Feature;

use App\Models\Path;
use App\Models\User;
use App\Support\ContentImporter;
use App\Support\DailyReminders;
use App\Support\LocalDay;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** "Today's reminder" on Home: the scholar-requested journeys, one lesson a day. */
class DailyRemindersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        ContentImporter::fromFile(database_path('data/book/13-loving-allah.json'), false);
        ContentImporter::fromFile(database_path('data/book/14-prophet-daily.json'), false);
    }

    public function test_every_lesson_of_both_journeys_is_a_reminder_with_a_story_and_an_action(): void
    {
        $all = DailyReminders::all('am');

        $this->assertCount(16, $all);
        foreach ($all as $reminder) {
            $this->assertNotEmpty($reminder['text'], $reminder['title']);
            $this->assertNotEmpty($reminder['action'], $reminder['title']);
            $this->assertStringNotContainsString('**', $reminder['text']);
        }
        // Interleaved: lesson 1 of each journey, then lesson 2 of each…
        $this->assertSame('ለማን ነው የምሰግደው?', $all[0]['title']);
        $this->assertStringStartsWith('ይህ ሰው ማን ነበር?', $all[1]['title']);
    }

    public function test_the_day_picks_the_same_reminder_as_the_app_formula(): void
    {
        // Days since 1970-01-01 (the app: Math.floor(Date.UTC(y, m-1, d) / 86400000) % count).
        $this->assertSame(20424 % 16, DailyReminders::indexFor('2025-12-02', 16));
        $this->assertSame((20424 + 1) % 16, DailyReminders::indexFor('2025-12-03', 16));
        $this->assertSame(0, DailyReminders::indexFor('2025-12-02', 0));

        $day = Carbon::parse('2025-12-02');
        $this->assertSame(DailyReminders::all('am')[20424 % 16], DailyReminders::forDay($day, 'am'));
    }

    public function test_home_shows_todays_reminder_linking_to_its_lesson(): void
    {
        $today = DailyReminders::forDay(LocalDay::today(), 'am');

        $this->actingAs($this->learner())->get('/app')
            ->assertOk()
            ->assertSee(__("Today's reminder"))
            ->assertSee($today['title'])
            ->assertSee(route('lessons.show', $today['lesson_id']));
    }

    public function test_the_phone_gets_the_whole_rotation_in_its_core_package(): void
    {
        $core = $this->get('/api/v1/content/package/core?locale=am')->assertOk()->streamedContent();

        $this->assertSame(DailyReminders::all('am'), json_decode($core, true)['daily_reminders']);
    }

    public function test_no_reminder_without_those_journeys(): void
    {
        Path::query()->delete();

        $this->assertNull(DailyReminders::forDay(LocalDay::today(), 'am'));
        $this->actingAs($this->learner())->get('/app')->assertOk()->assertDontSee(__("Today's reminder"));
    }

    private function learner(): User
    {
        return User::factory()->create(['phone' => '0911', 'city_id' => $this->cityId('Adama'), 'muslim_since' => today()]);
    }
}
