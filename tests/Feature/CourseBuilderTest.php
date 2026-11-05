<?php

namespace Tests\Feature;

use App\Filament\Pages\CourseBuilder;
use App\Filament\Resources\LessonResource\Pages\EditLesson;
use App\Filament\Widgets\LessonsToFinish;
use App\Filament\Widgets\NewestMembers;
use App\Filament\Widgets\StatsOverview;
use App\Models\Lesson;
use App\Models\Level;
use App\Models\Path;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CourseBuilderTest extends TestCase
{
    use RefreshDatabase;

    private Path $path;

    private Level $level;

    private Level $otherLevel;

    private Lesson $lesson;

    protected function setUp(): void
    {
        parent::setUp();

        $this->path = Path::create(['slug' => 'prayer', 'title' => ['am' => 'ሶላት'], 'order' => 1]);
        $this->level = $this->path->levels()->create(['slug' => 'l1', 'title' => ['am' => 'ውዱእ'], 'order' => 1]);
        $this->otherLevel = $this->path->levels()->create(['slug' => 'l2', 'title' => ['am' => 'ሶላት መስገድ'], 'order' => 2]);
        $this->lesson = $this->level->lessons()->create([
            'slug' => 'wudu', 'title' => ['am' => 'ውዱእ ማድረግ'], 'order' => 1,
            'content' => ['am' => [['type' => 'paragraph', 'text' => 'ጽሑፍ']]],
        ]);
        $this->lesson->quiz->questions()->create([
            'question' => ['am' => 'ጥያቄ?'], 'options' => ['am' => ['ሀ', 'ለ']], 'correct_index' => 0, 'points' => 5, 'order' => 1,
        ]);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function editor(): User
    {
        return User::factory()->create(['role' => 'editor']);
    }

    public function test_the_builder_shows_the_journey_its_levels_and_what_each_lesson_needs(): void
    {
        $this->actingAs($this->admin())
            ->get(CourseBuilder::getUrl(['journey' => $this->path->id]))
            ->assertOk()
            ->assertSee('ሶላት')
            ->assertSee('ውዱእ ማድረግ')
            ->assertSee('1 quiz question')
            ->assertSee('Add lesson');
    }

    public function test_adding_a_lesson_from_a_template_needs_only_a_title(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(CourseBuilder::class, ['pathId' => $this->path->id])
            ->callAction('addLesson', ['title' => 'ሶላት እንዴት', 'template' => 'how-to'], ['level' => $this->level->id])
            ->assertHasNoActionErrors()
            ->assertRedirect();

        $lesson = Lesson::where('level_id', $this->level->id)->latest('id')->first();
        $this->assertSame('ሶላት እንዴት', $lesson->getTranslation('title', 'am'));
        $this->assertStringStartsWith('lesson-', $lesson->slug); // Amharic: no Latin letters to slugify
        $this->assertSame(2, $lesson->order);
        $this->assertFalse($lesson->is_published);
        $this->assertSame('step', $lesson->getTranslation('content', 'am')[2]['type']);
        $this->assertNotNull($lesson->quiz);
    }

    public function test_dragging_a_lesson_into_another_level_saves_both_lists(): void
    {
        $this->actingAs($this->admin());
        $second = $this->otherLevel->lessons()->create(['slug' => 'x', 'title' => ['am' => 'ሁለተኛ'], 'order' => 1]);

        Livewire::test(CourseBuilder::class, ['pathId' => $this->path->id])
            ->call('saveLessonOrder', [
                $this->level->id => [],
                $this->otherLevel->id => [$this->lesson->id, $second->id],
            ]);

        $this->assertSame($this->otherLevel->id, $this->lesson->fresh()->level_id);
        $this->assertSame(1, $this->lesson->fresh()->order);
        $this->assertSame(2, $second->fresh()->order);
    }

    public function test_duplicating_a_lesson_copies_its_quiz_and_leaves_the_original_alone(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(CourseBuilder::class, ['pathId' => $this->path->id])
            ->callAction('duplicateLesson', [], ['lesson' => $this->lesson->id]);

        $copy = Lesson::where('slug', '!=', 'wudu')->sole();
        $this->assertSame('ውዱእ ማድረግ (copy)', $copy->getTranslation('title', 'am'));
        $this->assertSame(1, $copy->questions()->count());
        $this->assertSame(1, $this->lesson->questions()->count());
        $this->assertNotSame($this->lesson->quiz->id, $copy->quiz->id);
        $this->assertFalse($copy->is_published);
    }

    public function test_only_empty_levels_can_be_deleted(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(CourseBuilder::class, ['pathId' => $this->path->id])
            ->callAction('deleteLevel', [], ['level' => $this->level->id])
            ->callAction('deleteLevel', [], ['level' => $this->otherLevel->id]);

        $this->assertModelExists($this->level);
        $this->assertModelMissing($this->otherLevel);
    }

    public function test_editors_write_content_but_cannot_publish_or_manage_people(): void
    {
        $editor = $this->editor();
        $this->actingAs($editor);

        $this->get(CourseBuilder::getUrl())->assertOk();
        $this->get('/admin/users')->assertForbidden();
        $this->get('/admin/community-posts')->assertForbidden();

        // New work starts as a draft…
        $level = Level::create(['path_id' => $this->path->id, 'slug' => 'new', 'title' => ['am' => 'አዲስ'], 'is_published' => true]);
        $this->assertFalse($level->fresh()->is_published);

        // …and the published switch doesn't move for them.
        $this->lesson->update(['is_published' => false]);
        $this->assertTrue($this->lesson->fresh()->is_published);

        Livewire::test(CourseBuilder::class, ['pathId' => $this->path->id])
            ->assertActionHidden('toggleLessonPublished', ['lesson' => $this->lesson->id]);
    }

    public function test_editors_dashboard_is_a_writing_to_do_list_without_member_details(): void
    {
        $this->actingAs($this->editor())->get('/admin')->assertOk();

        Livewire::test(LessonsToFinish::class)
            ->assertSee('ውዱእ ማድረግ')
            ->assertSee('Add at least 3 quiz questions');

        $this->assertTrue(LessonsToFinish::canView());
        $this->assertFalse(StatsOverview::canView());
        $this->assertFalse(NewestMembers::canView());
    }

    public function test_learners_cannot_open_the_admin(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'user']))->get(CourseBuilder::getUrl())->assertForbidden();
    }

    public function test_the_lesson_editor_shows_a_checklist_of_what_is_missing(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(EditLesson::class, ['record' => $this->lesson->getRouteKey()])
            ->assertSee('1 content block')
            ->assertSee('Add at least 3 quiz questions')
            ->assertSee('Translate into');
    }

    public function test_the_lesson_editor_saves_without_a_url_name(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(EditLesson::class, ['record' => $this->lesson->getRouteKey()])
            ->fillForm(['slug' => '', 'title' => 'Making wudu'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('making-wudu', $this->lesson->fresh()->slug);
    }
}
