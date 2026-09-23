<?php

namespace Tests\Feature;

use App\Models\Badge;
use App\Models\ChecklistItem;
use App\Models\Lesson;
use App\Models\Level;
use App\Models\Path;
use App\Models\User;
use App\Services\GamificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GamificationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Regression test: current_streak_days / longest_streak_days / last_activity_date
     * were previously silently discarded because they weren't in User::$fillable, and
     * GamificationService::recordActivity() used $user->update([...]) (mass assignment).
     * They must be set via direct attribute assignment instead.
     */
    public function test_awarding_points_updates_streak_fields(): void
    {
        $user = User::factory()->create([
            'points_total' => 0,
            'current_streak_days' => 0,
            'longest_streak_days' => 0,
            'last_activity_date' => null,
        ]);

        app(GamificationService::class)->awardPoints($user, 10, 'lesson', 1, 'test');

        $user->refresh();

        $this->assertSame(10, $user->points_total);
        $this->assertSame(1, $user->current_streak_days);
        $this->assertSame(1, $user->longest_streak_days);
        $this->assertNotNull($user->last_activity_date);
    }

    public function test_badge_is_awarded_when_criteria_met(): void
    {
        $user = User::factory()->create();

        Badge::create([
            'slug' => 'first-lesson',
            'name' => ['am' => 'የመጀመሪያ ትምህርት'],
            'criteria' => ['type' => 'lessons_completed', 'value' => 1],
        ]);

        $path = Path::create(['slug' => 'p', 'title' => ['am' => 'p'], 'order' => 1]);
        $level = $path->levels()->create(['slug' => 'l', 'title' => ['am' => 'l'], 'order' => 1]);
        $lesson = $level->lessons()->create(['slug' => 'les', 'title' => ['am' => 'les'], 'points' => 10, 'order' => 1]);

        $user->progress()->create(['lesson_id' => $lesson->id, 'completed_at' => now()]);

        app(GamificationService::class)->checkBadges($user);

        $this->assertCount(1, $user->badges);
        $this->assertSame('first-lesson', $user->badges->first()->slug);
    }

    public function test_checklist_toggle_awards_and_reverses_points_via_api(): void
    {
        $user = User::factory()->create(['points_total' => 0]);
        $item = ChecklistItem::create(['slug' => 'fajr', 'title' => ['am' => 'ፈጅር'], 'points' => 5, 'order' => 1]);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/checklist/{$item->id}/toggle")
            ->assertOk()
            ->assertJson(['completed' => true, 'points_awarded' => 5]);

        $this->assertSame(5, $user->refresh()->points_total);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/checklist/{$item->id}/toggle")
            ->assertOk()
            ->assertJson(['completed' => false]);

        $this->assertSame(0, $user->refresh()->points_total);
    }

    /**
     * Regression test: the query joined lessons/levels/paths (all three have an
     * is_published column) and used an unqualified where('is_published', ...),
     * which MySQL rejects as an ambiguous column reference (500 error).
     */
    public function test_continue_endpoint_returns_next_incomplete_lesson(): void
    {
        $user = User::factory()->create();

        $path = Path::create(['slug' => 'p', 'title' => ['am' => 'p'], 'order' => 1]);
        $level = $path->levels()->create(['slug' => 'l', 'title' => ['am' => 'l'], 'order' => 1]);
        $lessonOne = $level->lessons()->create(['slug' => 'l1', 'title' => ['am' => 'l1'], 'points' => 10, 'order' => 1]);
        $lessonTwo = $level->lessons()->create(['slug' => 'l2', 'title' => ['am' => 'l2'], 'points' => 10, 'order' => 2]);

        $user->progress()->create(['lesson_id' => $lessonOne->id, 'completed_at' => now()]);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/me/continue')
            ->assertOk()
            ->assertJsonPath('data.id', $lessonTwo->id);
    }
}
