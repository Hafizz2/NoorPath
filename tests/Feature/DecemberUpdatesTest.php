<?php

namespace Tests\Feature;

use App\Models\ChecklistItem;
use App\Models\Lesson;
use App\Models\Path;
use App\Models\Popup;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\GiftReceived;
use App\Support\LocalDay;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * December 2026 updates: reading counts for the streak, quiz answers kept for
 * review, own habits can be deleted, pop-ups with "seen by" counts, the
 * notification inbox, "Muslim since birth", the mentors switch, error pages,
 * and a sync queue that a bad event can't block.
 */
class DecemberUpdatesTest extends TestCase
{
    use RefreshDatabase;

    public function test_reading_a_lesson_counts_for_the_streak(): void
    {
        $user = $this->user(['current_streak_days' => 4, 'longest_streak_days' => 4, 'last_activity_date' => LocalDay::today()->subDay()]);
        $lesson = $this->lesson();

        $this->sync($user, [$this->event('lesson.read', ['lesson_id' => $lesson->id])])
            ->assertJsonPath('results.0.status', 'applied')
            ->assertJsonPath('state.stats.current_streak_days', 5)
            ->assertJsonPath('state.stats.points_total', 0);

        // And from the web app.
        $other = $this->user(['email' => 'web@example.com']);
        $this->actingAs($other)->postJson('/api/v1/lessons/'.$lesson->id.'/read')->assertOk()->assertJsonPath('streak_days', 1);
    }

    public function test_reading_a_finished_lesson_again_still_counts_for_today(): void
    {
        $user = $this->user();
        $lesson = $this->lesson();
        $this->sync($user, [$this->event('lesson.complete', ['lesson_id' => $lesson->id], now()->subDay())]);
        $this->assertSame(1, $user->refresh()->current_streak_days);

        $this->sync($user, [$this->event('lesson.complete', ['lesson_id' => $lesson->id])])
            ->assertJsonPath('state.stats.current_streak_days', 2)
            ->assertJsonPath('results.0.result.points_awarded', 0);
    }

    public function test_a_failed_quiz_still_counts_and_its_answers_are_kept_for_review(): void
    {
        $user = $this->user();
        $lesson = $this->lesson();
        $question = $lesson->quiz->questions()->create([
            'question' => ['en' => 'Q'], 'options' => ['en' => ['A', 'B']], 'correct_index' => 1, 'points' => 5, 'order' => 1,
        ]);

        $this->sync($user, [$this->event('quiz.submit', ['lesson_id' => $lesson->id, 'answers' => [['question_id' => $question->id, 'answer' => 0]]])])
            ->assertJsonPath('results.0.result.passed', false)
            ->assertJsonPath('state.stats.current_streak_days', 1)
            ->assertJsonPath('state.progress.0.quiz_answers.'.$question->id, 0);

        $this->actingAs($user, 'sanctum')->getJson('/api/v1/lessons/'.$lesson->id)->assertJsonPath('data.progress.quiz_answers.'.$question->id, 0);
        $this->actingAs($user, 'sanctum')->getJson('/api/v1/lessons/'.$lesson->id)->assertJsonPath('data.progress.quiz_answers.'.$question->id, 0);
    }

    public function test_learners_can_delete_their_own_habits_only(): void
    {
        $user = $this->user();
        $other = $this->user(['email' => 'other@example.com']);
        $mine = $this->actingAs($user)->postJson('/api/v1/checklist', ['title' => 'Call my mother'])->assertCreated()->json('id');
        $theirs = $this->actingAs($other)->postJson('/api/v1/checklist', ['title' => 'Read Quran'])->assertCreated()->json('id');

        $this->actingAs($user)->deleteJson('/api/v1/checklist/'.$theirs)->assertNotFound();
        $this->actingAs($user)->deleteJson('/api/v1/checklist/'.$mine)->assertOk()->assertJsonPath('deleted', true);
        $this->assertFalse(ChecklistItem::find($mine)->is_active);

        // Offline, from the phone: a habit made and deleted in the same batch.
        $create = $this->event('checklist.create', ['title' => 'Walk']);
        $this->sync($user, [$create, $this->event('checklist.delete', ['item_client_id' => $create['id']])])
            ->assertJsonPath('results.1.status', 'applied')
            ->assertJsonCount(0, 'state.habits');
    }

    public function test_popups_show_until_ok_and_the_admin_sees_who_saw_them(): void
    {
        $user = $this->user();
        $popup = Popup::create(['title' => ['en' => 'Ramadan', 'am' => 'ረመዳን'], 'body' => ['en' => 'Ramadan Mubarak!', 'am' => 'ረመዳን ሙባረክ!']]);
        Popup::create(['title' => ['en' => 'Old'], 'body' => ['en' => 'x'], 'is_active' => false]);
        Popup::create(['title' => ['en' => 'Over'], 'body' => ['en' => 'x'], 'ends_at' => now()->subDay()]);

        $this->actingAs($user)->getJson('/api/v1/popups')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $popup->id);
        $this->actingAs($user)->postJson('/api/v1/popups/'.$popup->id.'/ack', ['platform' => 'web'])->assertNoContent();
        $this->actingAs($user)->getJson('/api/v1/popups')->assertJsonCount(0, 'data');

        // The phone: in the synced state, and OK'd through /sync (once, however often it's sent).
        $phone = $this->user(['email' => 'phone@example.com']);
        $this->sync($phone, [])->assertJsonPath('state.popups.0.id', $popup->id);
        $this->sync($phone, [$this->event('popup.ack', ['popup_id' => $popup->id]), $this->event('popup.ack', ['popup_id' => $popup->id])])
            ->assertJsonCount(0, 'state.popups');

        $this->assertSame(2, $popup->acknowledgements()->count());
        $this->assertSame(['app' => 1, 'web' => 1], $popup->acknowledgements()->pluck('platform')->countBy()->sortKeys()->all());
    }

    public function test_gifts_and_messages_reach_the_inbox_and_the_phone(): void
    {
        $user = $this->user();
        $user->notify(new GiftReceived(50, 0, 'Well done'));

        $this->actingAs($user)->getJson('/api/v1/me/inbox')->assertOk()->assertJsonPath('unread', 1)->assertJsonPath('data.0.kind', 'gift');
        $this->sync($user, [])->assertJsonPath('state.notices.0.gems', 50)->assertJsonPath('state.notices.0.read', false);

        $this->actingAs($user)->postJson('/api/v1/me/inbox/read-all')->assertNoContent();
        $this->actingAs($user)->getJson('/api/v1/me/inbox')->assertJsonPath('unread', 0);
        $this->actingAs($user)->get('/app/notifications')->assertOk()->assertSee('noorInbox', false);
    }

    public function test_one_broken_event_does_not_block_the_rest_of_the_queue(): void
    {
        $user = $this->user();
        $lesson = $this->lesson();

        $this->sync($user, [
            // An answer of the wrong shape for the question type.
            $this->event('quiz.submit', ['lesson_id' => $lesson->id, 'answers' => 'not-a-list']),
            $this->event('lesson.complete', ['lesson_id' => $lesson->id]),
        ])->assertOk()
            ->assertJsonPath('results.0.status', 'rejected')
            ->assertJsonPath('results.1.status', 'applied');
    }

    public function test_signing_up_as_muslim_since_birth(): void
    {
        $this->post('/app/register', [
            'name' => 'Yusuf Ali',
            'email' => 'yusuf@example.com',
            'phone' => '+251 911 223 344',
            'city_id' => $this->cityId('Adama'),
            'born_muslim' => '1',
            'shahada_date' => '',
            'password' => 'password123',
            'journey_stage' => 'while',
            'terms' => '1',
        ])->assertRedirect(route('home'));

        $user = User::where('email', 'yusuf@example.com')->firstOrFail();
        $this->assertTrue($user->born_muslim);
        $this->assertNull($user->muslim_since);
        $this->assertTrue($user->hasCompletedProfile());

        $this->postJson('/api/v1/auth/register', [
            'name' => 'Hawa', 'email' => 'hawa@example.com', 'password' => 'password123', 'phone' => '0911000000',
            'city_id' => $this->cityId('Adama'), 'born_muslim' => true, 'device_name' => 'Test',
        ])->assertCreated()->assertJsonPath('state.user.born_muslim', true);
    }

    public function test_mentors_are_off_until_switched_on_in_the_admin(): void
    {
        $user = $this->user();
        $this->actingAs($user)->get('/app/mentors')->assertNotFound();
        $this->actingAs($user)->getJson('/api/v1/mentors')->assertNotFound();
        $this->sync($user, [])->assertJsonPath('state.features.mentors', false);

        Setting::put('mentors_enabled', true);
        $this->actingAs($user)->get('/app/mentors')->assertOk();
        $this->sync($user, [])->assertJsonPath('state.features.mentors', true);
    }

    public function test_the_chat_is_off_until_switched_on_and_search_takes_its_place(): void
    {
        $user = $this->user();
        $this->sync($user, [])->assertJsonPath('state.features.chat', false);
        $this->actingAs($user)->get('/app')->assertOk()
            ->assertDontSee('noorChat()', false)
            ->assertDontSee('class="noor-chat-fab', false); // no floating button: Search is on the page itself

        Setting::put('chat_enabled', true);
        $this->sync($user, [])->assertJsonPath('state.features.chat', true);
        $this->actingAs($user)->get('/app')->assertOk()->assertSee('noorChat()', false);
    }

    public function test_moving_a_journey_makes_phones_take_its_new_place(): void
    {
        $first = $this->lesson()->level->path;
        $second = $this->lesson()->level->path;
        $second->update(['order' => 5]);
        \App\Support\ContentPackages::flush();
        $before = collect(\App\Support\ContentPackages::manifest('en')['packages'])->keyBy('id');

        $second->update(['order' => 0]);
        $first->update(['order' => 1]);
        \App\Support\ContentPackages::flush();
        $after = collect(\App\Support\ContentPackages::manifest('en')['packages'])->keyBy('id');

        $this->assertSame(1, $after['path-'.$second->id]['order']);
        $this->assertNotSame($before['path-'.$second->id]['checksum'], $after['path-'.$second->id]['checksum']);
        $file = $this->getJson('/api/v1/content/package/path-'.$second->id.'?locale=en')->assertOk()->baseResponse->getFile()->getPathname();
        $this->assertSame(1, json_decode(file_get_contents($file), true)['order']);
    }

    public function test_error_pages_are_rihlas_own(): void
    {
        $this->get('/app/no-such-page')->assertNotFound()->assertSee('ይህ ገጽ አልተገኘም')->assertSee('rihla-wordmark', false);
    }

    private function sync(User $user, array $events)
    {
        return $this->actingAs($user, 'sanctum')->postJson('/api/v1/sync', ['events' => $events]);
    }

    private function event(string $type, array $payload, $at = null): array
    {
        return ['id' => (string) Str::uuid(), 'type' => $type, 'at' => ($at ?? now())->toIso8601String(), 'payload' => $payload];
    }

    private function user(array $attributes = []): User
    {
        return User::factory()->create(['phone' => '0911000000', 'city_id' => $this->cityId('Adama'), 'muslim_since' => today(), ...$attributes]);
    }

    private function lesson(): Lesson
    {
        $path = Path::create(['slug' => 'p-'.Str::random(5), 'title' => ['en' => 'Faith'], 'order' => 1, 'is_published' => true]);
        $level = $path->levels()->create(['slug' => 'l', 'title' => ['en' => 'Basics'], 'order' => 1, 'is_published' => true]);

        return $level->lessons()->create(['slug' => 'wudu-'.Str::random(4), 'title' => ['en' => 'Wudu'], 'points' => 10, 'order' => 1, 'is_published' => true]);
    }
}
