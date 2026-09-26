<?php

namespace Tests\Feature;

use App\Filament\ContentBlocks;
use App\Filament\Resources\GuideResource\Pages\CreateGuide;
use App\Filament\Resources\LessonResource\Pages\EditLesson;
use App\Models\Guide;
use App\Models\Path;
use App\Models\User;
use App\Models\UserLessonProgress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ContentAndGuidesTest extends TestCase
{
    use RefreshDatabase;

    private function makeLessons(int $count = 2): array
    {
        $path = Path::create(['slug' => 'p', 'title' => ['en' => 'Path'], 'order' => 1, 'is_published' => true]);
        $level = $path->levels()->create(['slug' => 'l', 'title' => ['en' => 'Level'], 'order' => 1, 'is_published' => true]);

        return collect(range(1, $count))->map(fn ($i) => $level->lessons()->create([
            'slug' => "lesson-$i",
            'title' => ['en' => "Lesson $i"],
            'content' => ['en' => [
                ['type' => 'hero', 'title' => "Lesson $i", 'image' => 'lessons/media/hero.png'],
                ['type' => 'paragraph', 'text' => 'Intro'],
                ['type' => 'image', 'url' => 'lessons/media/hands.png', 'caption' => 'Hands'],
                ['type' => 'step', 'number' => 7, 'title' => 'First', 'text' => 'Do this'],
                ['type' => 'list', 'items' => [['bold' => 'Tip:', 'text' => 'be calm']]],
                ['type' => 'step', 'number' => 3, 'title' => 'Second', 'text' => 'Then this'],
                ['type' => 'next', 'title' => 'Stale typed title'],
            ]],
            'status' => 'complete',
            'points' => 10,
            'order' => $i,
            'is_published' => true,
        ]))->all();
    }

    public function test_continue_says_start_here_for_a_brand_new_learner(): void
    {
        [$first] = $this->makeLessons();
        $user = User::factory()->create(['phone' => '0911000000', 'city_id' => $this->cityId('Adama'), 'muslim_since' => today()]);

        $this->actingAs($user)->getJson('/api/v1/me/continue')
            ->assertJsonPath('data.id', $first->id)
            ->assertJsonPath('data.started', false);

        UserLessonProgress::create(['user_id' => $user->id, 'lesson_id' => $first->id, 'completed_at' => now()]);

        $this->actingAs($user)->getJson('/api/v1/me/continue')->assertJsonPath('data.started', true);
    }

    public function test_lesson_api_numbers_steps_and_computes_next_lesson(): void
    {
        [$first, $second] = $this->makeLessons();

        $res = $this->getJson('/api/v1/lessons/'.$first->id)->assertOk();

        $content = collect($res->json('data.content'));
        $this->assertSame([1, 2], $content->where('type', 'step')->pluck('number')->values()->all());
        $this->assertFalse($content->contains('type', 'next'));
        $res->assertJsonPath('data.next_lesson.id', $second->id);
    }

    public function test_builder_state_round_trips_to_the_stored_shape(): void
    {
        $stored = [
            ['type' => 'heading', 'text' => 'Before you begin'],
            ['type' => 'image', 'url' => 'lessons/media/a.png', 'caption' => 'Hands'],
            ['type' => 'list', 'items' => [['text' => 'One'], ['text' => 'Two']]],
        ];

        $builder = ContentBlocks::toBuilderState($stored);
        $this->assertSame(['type' => 'heading', 'data' => ['text' => 'Before you begin']], $builder[0]);

        // Simulate Filament's raw FileUpload state ([uuid => path]) coming back.
        $builder[1]['data']['url'] = ['3f1c' => 'lessons/media/a.png'];

        $this->assertSame($stored, ContentBlocks::normalize($builder));
    }

    public function test_admin_can_save_a_lesson_through_the_block_builder(): void
    {
        [$lesson] = $this->makeLessons(1);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);

        Livewire::test(EditLesson::class, ['record' => $lesson->getRouteKey()])
            ->call('save')
            ->assertHasNoErrors();

        $content = $lesson->fresh()->getTranslation('content', 'en');
        $this->assertSame(['hero', 'paragraph', 'image', 'step', 'list', 'step'], array_column($content, 'type'));
        $this->assertSame('First', $content[3]['title']);
        $this->assertArrayNotHasKey('data', $content[3]);
        $this->assertSame('lessons/media/hands.png', $content[2]['url']);
        $this->assertSame('lessons/media/hero.png', $content[0]['image']);
        $this->assertSame([['text' => 'Tip: be calm']], $content[4]['items']);
    }

    public function test_admin_can_open_the_guide_editor(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get('/admin/guides/create')
            ->assertOk();

        Livewire::test(CreateGuide::class)->assertOk();
    }

    public function test_guides_api_lists_published_guides_only(): void
    {
        Guide::create(['slug' => 'how-to-pray', 'category' => 'prayer', 'title' => ['en' => 'How to pray'], 'content' => ['en' => [['type' => 'step', 'title' => 'Stand', 'text' => 'Face the qibla']]], 'is_published' => true]);
        Guide::create(['slug' => 'draft', 'category' => 'prayer', 'title' => ['en' => 'Draft'], 'is_published' => false]);

        $this->getJson('/api/v1/guides')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.step_count', 1)
            ->assertJsonPath('data.0.category_label', 'ሰላት');

        $this->getJson('/api/v1/guides/how-to-pray')->assertOk()->assertJsonPath('data.content.0.number', 1);
        $this->getJson('/api/v1/guides/draft')->assertNotFound();
        $this->get('/guides')->assertOk();
        $this->get('/guides/how-to-pray')->assertOk()->assertSee('How to pray');
    }

    public function test_api_signup_requires_profile_fields(): void
    {
        $this->postJson('/api/v1/auth/register', ['name' => 'A', 'email' => 'a@example.com', 'password' => 'password123'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['phone', 'city_id', 'islam_amount', 'islam_unit']);

        $this->postJson('/api/v1/auth/register', [
            'name' => 'A', 'email' => 'a@example.com', 'password' => 'password123',
            'phone' => '+251911000000', 'city_id' => $this->cityId('Bahir Dar'), 'islam_amount' => 2, 'islam_unit' => 'years',
        ])->assertCreated()->assertJsonPath('user.city_id', $this->cityId('Bahir Dar'));

        $this->assertSame(today()->subYears(2)->toDateString(), User::firstWhere('email', 'a@example.com')->muslim_since->toDateString());
    }
}
