<?php

namespace Tests\Feature;

use App\Models\Badge;
use App\Models\ChecklistItem;
use App\Models\CommunityPost;
use App\Models\Lesson;
use App\Models\Level;
use App\Models\Path;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSmokeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Path $path;

    private Level $level;

    private Lesson $lesson;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);

        $this->path = Path::create([
            'slug' => 'path-01-faith',
            'title' => ['am' => 'እምነትህ'],
            'order' => 1,
        ]);

        $this->level = $this->path->levels()->create([
            'slug' => 'level-01-1',
            'title' => ['am' => 'ሁለቱ ምስክርነቶች'],
            'order' => 1,
        ]);

        $this->lesson = $this->level->lessons()->create([
            'slug' => 'faith-01-two-testimonies',
            'title' => ['am' => 'ሁለቱ ምስክርነቶች'],
            'content' => ['am' => [['type' => 'heading', 'text' => 'ለምን «ከአላህ በስተቀር» እንላለን?'], ['type' => 'paragraph', 'text' => 'ወደ እስልምና ለመግባት...']]],
            'status' => 'complete',
            'points' => 20,
            'order' => 1,
        ]);

        $this->lesson->quiz->questions()->create([
            'question' => ['am' => '«ከአላህ በስተቀር» የሚለው ቃል ስንት መሠረቶች አሉት?'],
            'options' => ['am' => ['አንድ', 'ሁለት', 'ሦስት']],
            'correct_index' => 1,
            'explanation' => ['am' => 'ሁለት መሠረቶች አሉት።'],
            'points' => 5,
            'order' => 1,
        ]);

        Badge::create([
            'slug' => 'first-lesson',
            'name' => ['am' => 'የመጀመሪያ ትምህርት'],
            'criteria' => ['type' => 'lessons_completed', 'value' => 1],
        ]);

        ChecklistItem::create([
            'slug' => 'fajr',
            'title' => ['am' => 'የፈጅር ሰላት'],
            'points' => 5,
            'order' => 1,
        ]);
    }

    public function test_admin_can_view_paths_list(): void
    {
        $this->actingAs($this->admin)
            ->get('/admin/paths')
            ->assertOk()
            ->assertSee('እምነትህ')
            ->assertSee('Open in Course Builder');
    }

    public function test_admin_can_view_a_path_edit_page_with_levels_relation_manager(): void
    {
        $this->actingAs($this->admin)
            ->get("/admin/paths/{$this->path->id}/edit")
            ->assertOk()
            ->assertSee('Levels');
    }

    public function test_admin_can_view_a_level_edit_page_with_lessons_relation_manager(): void
    {
        $this->actingAs($this->admin)
            ->get("/admin/levels/{$this->level->id}/edit")
            ->assertOk()
            ->assertSee('Lessons');
    }

    public function test_admin_can_view_the_lesson_edit_page_with_block_builder(): void
    {
        $this->actingAs($this->admin)
            ->get("/admin/lessons/{$this->lesson->id}/edit")
            ->assertOk()
            ->assertSee('ለምን «ከአላህ በስተቀር» እንላለን?');
    }

    public function test_admin_can_open_a_lessons_quiz_questions_tab(): void
    {
        $this->actingAs($this->admin)
            ->get("/admin/lessons/{$this->lesson->id}/edit?activeRelationManager=0")
            ->assertOk()
            ->assertSee('Quiz questions');
    }

    public function test_admin_can_view_badges_list(): void
    {
        $this->actingAs($this->admin)
            ->get('/admin/badges')
            ->assertOk()
            ->assertSee('lessons_completed');
    }

    public function test_admin_can_view_checklist_items_list(): void
    {
        $this->actingAs($this->admin)
            ->get('/admin/checklist-items')
            ->assertOk()
            ->assertSee('የፈጅር ሰላት');
    }

    public function test_admin_can_view_community_posts_moderation_queue(): void
    {
        CommunityPost::create([
            'user_id' => $this->admin->id,
            'title' => 'Test story',
            'body' => 'Body text here.',
            'status' => 'pending',
        ]);

        $this->actingAs($this->admin)
            ->get('/admin/community-posts')
            ->assertOk()
            ->assertSee('Test story');
    }

    public function test_admin_can_view_announcements_list(): void
    {
        $this->actingAs($this->admin)
            ->get('/admin/announcements')
            ->assertOk();
    }

    public function test_admin_can_view_users_list(): void
    {
        $this->actingAs($this->admin)
            ->get('/admin/users')
            ->assertOk();
    }

    public function test_non_admin_cannot_access_the_admin_panel(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)
            ->get('/admin/paths')
            ->assertForbidden();
    }
}
