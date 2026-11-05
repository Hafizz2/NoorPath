<?php

namespace Tests\Feature;

use App\Filament\Resources\GuideResource\Pages\EditGuide;
use App\Filament\Resources\LessonResource\Pages\EditLesson;
use App\Filament\Widgets\LearnersByCity;
use App\Filament\Widgets\LearningActivityChart;
use App\Filament\Widgets\PopularLessons;
use App\Filament\Widgets\StatsOverview;
use App\Filament\Widgets\TimeInIslamChart;
use App\Models\Guide;
use App\Models\Lesson;
use App\Models\Path;
use App\Models\User;
use App\Models\UserLessonProgress;
use App\Support\SampleContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class SampleContentTest extends TestCase
{
    use RefreshDatabase;

    private const ALL_BLOCKS = ['hero', 'paragraph', 'heading', 'quote', 'arabic', 'audio', 'image', 'gallery', 'step', 'video', 'list', 'note', 'flashcards', 'check', 'accordion', 'file', 'divider'];

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Path::create(['slug' => 'path-03-prayer', 'title' => ['am' => 'ሠላትህ'], 'order' => 3]);
    }

    public function test_the_sample_lesson_uses_every_block_and_question_type_and_stays_a_draft(): void
    {
        SampleContent::install();
        SampleContent::install(); // running it again updates, never duplicates

        $lesson = Lesson::where('slug', SampleContent::LESSON_SLUG)->sole();
        $this->assertFalse($lesson->is_published);
        $this->assertFalse($lesson->level->is_published);
        $this->assertSame('path-03-prayer', $lesson->level->path->slug);

        $types = array_column($lesson->getTranslation('content', 'am'), 'type');
        $this->assertEqualsCanonicalizing(self::ALL_BLOCKS, array_values(array_unique($types)));

        $this->assertSame(6, $lesson->questions()->count());
        $this->assertEqualsCanonicalizing(
            ['choice', 'true_false', 'image_choice', 'order', 'match'],
            $lesson->questions()->pluck('type')->unique()->values()->all(),
        );
        $this->assertSame(1, $lesson->questions()->whereNotNull('audio')->count());

        foreach (['fatiha-sample.m4a', 'fatiha-steps.mp4', 'fatiha-steps.webp', 'fatiha-worksheet.pdf', 'fatiha-gallery-3.webp'] as $file) {
            Storage::disk('public')->assertExists('samples/'.$file);
        }

        $guide = Guide::where('slug', SampleContent::GUIDE_SLUG)->sole();
        $this->assertFalse($guide->is_published);
        $this->assertSame('ከምግብ በፊትና በኋላ የሚባሉ ዱዓዎች', $guide->getTranslation('title', 'am'));
    }

    public function test_the_app_can_show_it_and_the_editors_can_open_and_save_it(): void
    {
        SampleContent::install();
        $lesson = Lesson::where('slug', SampleContent::LESSON_SLUG)->sole();

        $data = $this->getJson('/api/v1/lessons/'.$lesson->id)->assertOk()->json('data');
        $video = collect($data['content'])->firstWhere('type', 'video');
        $this->assertStringEndsWith('/storage/samples/fatiha-steps.mp4', $video['video_file']);
        $this->assertGreaterThan(1000, collect($data['content'])->firstWhere('type', 'file')['file_size']);
        $this->assertCount(6, $data['quiz']['questions']);

        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $before = $lesson->getTranslation('content', 'am');
        Livewire::test(EditLesson::class, ['record' => $lesson->getRouteKey()])
            ->call('save')
            ->assertHasNoFormErrors();
        // Every block survives a round trip through the editor, files included.
        $after = $lesson->fresh()->getTranslation('content', 'am');
        $this->assertSame(array_column($before, 'type'), array_column($after, 'type'));
        $this->assertSame('samples/fatiha-steps.mp4', collect($after)->firstWhere('type', 'video')['video_file']);
        $this->assertCount(3, collect($after)->firstWhere('type', 'gallery')['images']);

        $guide = Guide::where('slug', SampleContent::GUIDE_SLUG)->sole();
        Livewire::test(EditGuide::class, ['record' => $guide->getRouteKey()])
            ->call('save')
            ->assertHasNoFormErrors();
    }

    public function test_the_dashboard_shows_signups_activity_and_cities(): void
    {
        SampleContent::install();
        $lesson = Lesson::where('slug', SampleContent::LESSON_SLUG)->sole();
        $learner = User::factory()->create(['muslim_since' => today()->subWeeks(2)]);
        UserLessonProgress::create(['user_id' => $learner->id, 'lesson_id' => $lesson->id, 'completed_at' => now(), 'quiz_score_percent' => 80, 'quiz_passed' => true]);

        $this->actingAs(User::factory()->create(['role' => 'admin']));

        Livewire::test(StatsOverview::class)
            ->assertSee('New today')
            ->assertSee('Quiz pass rate')
            ->assertSee('100%')
            ->assertSee('Daily tasks done');
        Livewire::test(LearningActivityChart::class)->assertOk();
        Livewire::test(LearnersByCity::class)->assertOk();
        Livewire::test(TimeInIslamChart::class)->assertOk();
        Livewire::test(PopularLessons::class)->assertSee('ሱረቱል ፋቲሓ');
    }
}
