<?php

namespace Tests\Feature;

use App\Models\ChecklistItem;
use App\Models\Lesson;
use App\Models\Path;
use App\Models\User;
use App\Models\UserChecklistLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Installable app (PWA) and offline use: ticks and quizzes made offline are replayed later. */
class OfflineAppTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_replayed_offline_tick_is_saved_once_for_the_day_it_was_made(): void
    {
        $user = $this->user();
        $item = ChecklistItem::create(['slug' => 'fajr', 'type' => 'prayer', 'title' => ['en' => 'Fajr'], 'points' => 5, 'order' => 1, 'is_active' => true]);
        $yesterday = today()->subDay()->toDateString();

        // The same "done" sent twice (e.g. the answer was lost the first time) must not undo itself.
        foreach ([1, 2] as $attempt) {
            $this->actingAs($user)->postJson("/api/v1/checklist/{$item->id}/toggle", ['date' => $yesterday, 'completed' => true])
                ->assertOk()->assertJsonPath('completed', true);
        }

        $this->assertSame(1, UserChecklistLog::where('user_id', $user->id)->whereDate('log_date', $yesterday)->count());
        $this->assertSame(5, $user->fresh()->points_total);

        $this->actingAs($user)->postJson("/api/v1/checklist/{$item->id}/toggle", ['date' => $yesterday, 'completed' => false])
            ->assertOk()->assertJsonPath('completed', false);
        $this->assertSame(0, UserChecklistLog::where('user_id', $user->id)->count());
    }

    public function test_offline_ticks_cannot_change_old_or_future_days(): void
    {
        $user = $this->user();
        $item = ChecklistItem::create(['slug' => 'fajr', 'type' => 'prayer', 'title' => ['en' => 'Fajr'], 'points' => 5, 'order' => 1, 'is_active' => true]);

        foreach ([today()->subDays(8), today()->addDay()] as $day) {
            $this->actingAs($user)->postJson("/api/v1/checklist/{$item->id}/toggle", ['date' => $day->toDateString(), 'completed' => true])
                ->assertStatus(422);
        }
        $this->assertSame(0, UserChecklistLog::count());
    }

    public function test_the_old_tick_without_a_date_still_toggles_today(): void
    {
        $user = $this->user();
        $item = ChecklistItem::create(['slug' => 'fajr', 'type' => 'prayer', 'title' => ['en' => 'Fajr'], 'points' => 5, 'order' => 1, 'is_active' => true]);

        $this->actingAs($user)->postJson("/api/v1/checklist/{$item->id}/toggle")->assertJsonPath('completed', true);
        $this->actingAs($user)->postJson("/api/v1/checklist/{$item->id}/toggle")->assertJsonPath('completed', false);
    }

    public function test_a_lesson_carries_its_answers_so_the_quiz_works_offline(): void
    {
        $lesson = $this->lesson();
        $lesson->quiz->questions()->create(['question' => ['en' => 'Q'], 'options' => ['en' => ['A', 'B']], 'correct_index' => 1, 'explanation' => ['en' => 'Because B.'], 'points' => 5, 'order' => 1]);

        $this->actingAs($this->user())->getJson("/api/v1/lessons/{$lesson->id}")
            ->assertOk()
            ->assertJsonPath('data.quiz.questions.0.correct_index', 1)
            ->assertJsonPath('data.quiz.questions.0.explanation', 'Because B.');
    }

    public function test_the_app_can_be_installed_and_has_an_offline_page(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('manifest.webmanifest', false)
            ->assertSee('apple-touch-icon', false)
            ->assertDontSee('cdn.tailwindcss.com', false);

        $manifest = json_decode(file_get_contents(public_path('manifest.webmanifest')), true);
        $this->assertSame('Rihla', $manifest['name']);
        $this->assertSame('standalone', $manifest['display']);
        foreach ($manifest['icons'] as $icon) {
            $this->assertFileExists(public_path($icon['src']));
        }
        $this->assertFileExists(public_path('sw.js'));

        $this->get('/offline')->assertOk()->assertSee(__('You are offline'));
    }

    public function test_the_play_store_app_is_linked_to_the_site(): void
    {
        $this->getJson('/.well-known/assetlinks.json')->assertOk()->assertExactJson([]);

        config(['services.android.package' => 'app.rihla.twa', 'services.android.sha256_fingerprints' => ['AB:CD']]);

        $this->getJson('/.well-known/assetlinks.json')
            ->assertOk()
            ->assertJsonPath('0.target.package_name', 'app.rihla.twa')
            ->assertJsonPath('0.target.sha256_cert_fingerprints', ['AB:CD']);
    }

    public function test_the_shahada_date_is_saved_and_shown_on_the_profile(): void
    {
        $user = $this->user();

        $this->actingAs($user)->get('/profile/edit')->assertOk()->assertSee('shahada_date', false);
        $this->actingAs($user)->post('/profile/edit', [
            'name' => 'Amina Yusuf', 'phone' => '0911223344', 'city_id' => $this->cityId('Adama'), 'shahada_date' => '2025-03-12',
        ])->assertRedirect(route('profile'));
        $this->assertSame('2025-03-12', $user->fresh()->muslim_since->toDateString());

        // Amharic shows the Ethiopian calendar date; English the usual one. No made-up "@username".
        app()->setLocale('am');
        $this->actingAs($user)->get('/profile')->assertOk()->assertSee('3 መጋቢት 2017 ዓ.ም')->assertDontSee('@aminayusuf');
        $this->actingAs($user)->withSession(['locale' => 'en'])->get('/profile')->assertSee('12 March 2025');

        $this->actingAs($user)->post('/profile/edit', ['name' => 'A', 'phone' => '0911223344', 'city_id' => $this->cityId('Adama'), 'shahada_date' => today()->addDay()->toDateString()])
            ->assertSessionHasErrors('shahada_date');
    }

    private function user(): User
    {
        return User::factory()->create(['phone' => '0911000000', 'city_id' => $this->cityId('Adama'), 'muslim_since' => today()]);
    }

    private function lesson(): Lesson
    {
        $path = Path::create(['slug' => 'p', 'title' => ['en' => 'Faith'], 'order' => 1, 'is_published' => true]);
        $level = $path->levels()->create(['slug' => 'l', 'title' => ['en' => 'Basics'], 'order' => 1, 'is_published' => true]);

        return $level->lessons()->create(['slug' => 'wudu', 'title' => ['en' => 'Wudu'], 'points' => 10, 'order' => 1, 'is_published' => true]);
    }
}
