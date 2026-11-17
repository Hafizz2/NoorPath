<?php

namespace Tests\Feature;

use App\Models\Lesson;
use App\Models\Level;
use App\Models\Path;
use App\Models\Question;
use App\Models\User;
use App\Support\ContentImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContentImportTest extends TestCase
{
    use RefreshDatabase;

    private function importStarter(): ContentImporter
    {
        return ContentImporter::fromFile(database_path('data/content-seed.json'));
    }

    public function test_the_starter_curriculum_replaces_old_content(): void
    {
        $old = Path::create(['slug' => 'old-sample', 'title' => ['en' => 'Old'], 'order' => 99, 'is_published' => true]);

        $importer = $this->importStarter();

        $this->assertNull(Path::find($old->id));
        $this->assertSame(['paths' => 13, 'levels' => 13, 'lessons' => 72, 'questions' => 4, 'guides' => 0], $importer->counts);
        $this->assertSame('መግቢያ', Path::orderBy('order')->first()->getTranslation('title', 'am'));
        $this->assertSame('Foundations', Path::orderBy('order')->first()->getTranslation('title', 'en'));
    }

    public function test_the_full_lesson_becomes_blocks_with_its_amharic_quiz(): void
    {
        $this->importStarter();

        $lesson = Lesson::where('slug', 'faith-01-two-testimonies')->firstOrFail();
        $blocks = $lesson->getTranslation('content', 'am');

        $this->assertSame(['heading', 'paragraph'], [$blocks[0]['type'], $blocks[1]['type']]);
        $this->assertSame(10, count($blocks));
        $this->assertSame('complete', $lesson->status);
        $this->assertStringStartsWith("'ከአላህ በስተቀር", $lesson->getTranslation('summary', 'am'));

        $first = $lesson->quiz->questions()->first();
        $this->assertSame(['አንድ', 'ሁለት', 'ሦስት', 'አምስት'], $first->getTranslation('options', 'am'));
        $this->assertSame(1, $first->correct_index);
        $this->assertSame(4, $lesson->quiz->questions()->count());
    }

    public function test_the_app_shows_it_in_amharic_and_falls_back_in_english(): void
    {
        $this->importStarter();
        $lesson = Lesson::where('slug', 'faith-01-two-testimonies')->firstOrFail();

        $this->getJson("/api/v1/lessons/{$lesson->id}")
            ->assertJsonPath('data.title', 'ሁለቱ ምስክርነቶች')
            ->assertJsonPath('data.quiz.questions.1.options.1', 'ከአላህ ውጪ የሚመለክን ሁሉ መካድ');

        // English: English title where the file has one, otherwise the Amharic.
        $this->getJson("/api/v1/lessons/{$lesson->id}?locale=en")
            ->assertJsonPath('data.title', 'The Two Testimonies')
            ->assertJsonPath('data.level.title', 'ሁለቱ ምስክርነቶች');

        // A brand-new learner starts at the very first lesson (Foundations).
        $user = User::factory()->create(['phone' => '0911', 'city_id' => $this->cityId('Adama'), 'muslim_since' => today()]);
        $this->actingAs($user)->getJson('/api/v1/me/continue')->assertJsonPath('data.id', Lesson::where('slug', 'found-01')->value('id'));

        // Outline-only lessons still open (with a "being prepared" note in the app).
        $this->actingAs($user)->get('/app/lessons/'.Lesson::where('slug', 'found-01')->value('id'))->assertOk();
    }

    public function test_importing_again_with_keep_updates_without_duplicates(): void
    {
        $this->importStarter();
        ContentImporter::fromFile(database_path('data/content-seed.json'), replaceExisting: false);

        $this->assertSame(13, Path::count());
        $this->assertSame(13, Level::count());
        $this->assertSame(72, Lesson::count());
        $this->assertSame(4, Question::count());
    }
}
