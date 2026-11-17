<?php

namespace Tests\Feature;

use App\Filament\ContentBlocks;
use App\Filament\Resources\LessonResource\Pages\EditLesson;
use App\Filament\Resources\LessonResource\RelationManagers\QuestionsRelationManager;
use App\Models\City;
use App\Models\Lesson;
use App\Models\Path;
use App\Models\Question;
use App\Models\User;
use App\Support\MediaOptimizer;
use App\Support\QuestionParser;
use Filament\Forms\Components\Repeater;
use Filament\Tables\Actions\CreateAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class LessonMediaAndQuizTypesTest extends TestCase
{
    use RefreshDatabase;

    private Lesson $lesson;

    protected function setUp(): void
    {
        parent::setUp();

        $path = Path::create(['slug' => 'p', 'title' => ['am' => 'ጉዞ'], 'order' => 1]);
        $level = $path->levels()->create(['slug' => 'l', 'title' => ['am' => 'ደረጃ'], 'order' => 1]);
        $this->lesson = $level->lessons()->create(['slug' => 'x', 'title' => ['am' => 'ትምህርት'], 'order' => 1]);
    }

    private function learner(): User
    {
        $city = City::create(['name' => ['am' => 'አዳማ']]);

        return User::factory()->create(['phone' => '0911', 'city_id' => $city->id, 'muslim_since' => today()]);
    }

    // ── Media blocks ────────────────────────────────────────────────────

    public function test_media_and_interactive_blocks_reach_the_app_ready_to_play(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('lessons/media/clip.mp4', 'video');
        Storage::disk('public')->put('lessons/media/clip.webp', 'thumbnail');
        Storage::disk('public')->put('lessons/media/chart.pdf', str_repeat('x', 2048));

        $this->lesson->update(['content' => ['am' => [
            ['type' => 'gallery', 'images' => ['lessons/media/a.webp', 'lessons/media/b.webp'], 'caption' => 'ሥዕሎች'],
            ['type' => 'audio', 'audio' => 'lessons/media/fatiha.m4a', 'title' => 'ፋቲሓ'],
            ['type' => 'video', 'source' => 'upload', 'video_file' => 'lessons/media/clip.mp4', 'video_url' => 'https://youtu.be/dQw4w9WgXcQ'],
            ['type' => 'video', 'source' => 'youtube', 'video_url' => 'https://youtu.be/dQw4w9WgXcQ'],
            ['type' => 'file', 'file' => 'lessons/media/chart.pdf', 'title' => 'ሰንጠረዥ'],
            ['type' => 'check', 'question' => 'ጥያቄ?', 'options' => ['ሀ', 'ለ'], 'correct' => '1'],
            ['type' => 'flashcards', 'cards' => ['k1' => ['front' => 'اللهُ أَكْبَرُ', 'back' => 'አላህ ታላቅ ነው']]],
        ]]]);

        $blocks = $this->getJson('/api/v1/lessons/'.$this->lesson->id)->assertOk()->json('data.content');

        $this->assertStringEndsWith('/storage/lessons/media/b.webp', $blocks[0]['images'][1]);
        $this->assertStringEndsWith('/storage/lessons/media/fatiha.m4a', $blocks[1]['audio']);
        // An uploaded clip plays from our server, with its automatic thumbnail — not from YouTube.
        $this->assertStringEndsWith('/storage/lessons/media/clip.mp4', $blocks[2]['video_file']);
        $this->assertStringEndsWith('/storage/lessons/media/clip.webp', $blocks[2]['poster']);
        $this->assertNull($blocks[2]['embed_url']);
        $this->assertSame('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', $blocks[3]['embed_url']);
        $this->assertSame(2048, $blocks[4]['file_size']);
        $this->assertSame(1, $blocks[5]['correct']);
        $this->assertSame([['front' => 'اللهُ أَكْبَرُ', 'back' => 'አላህ ታላቅ ነው']], $blocks[6]['cards']);
    }

    public function test_gallery_and_video_blocks_round_trip_through_the_editor(): void
    {
        $stored = [
            ['type' => 'gallery', 'images' => ['a.webp', 'b.webp'], 'caption' => 'c'],
            ['type' => 'video', 'video_url' => 'https://youtu.be/dQw4w9WgXcQ'],
            ['type' => 'file', 'file' => 'x.pdf', 'file_name' => ['x.pdf' => 'Chart.pdf'], 'title' => 't'],
        ];

        $builder = ContentBlocks::toBuilderState($stored);
        $this->assertSame('youtube', $builder[1]['data']['source']); // older videos open on the YouTube tab
        $this->assertCount(2, $builder[0]['data']['images']);

        $back = ContentBlocks::normalize($builder);
        $this->assertSame(['a.webp', 'b.webp'], $back[0]['images']);
        $this->assertSame('Chart.pdf', $back[2]['file_name']);
    }

    public function test_without_ffmpeg_uploads_are_kept_as_they_are(): void
    {
        Process::fake(['*' => Process::result(exitCode: 1)]);

        $this->assertFalse(MediaOptimizer::available());
        $this->assertNull(MediaOptimizer::audio(__FILE__));
    }

    public function test_recordings_are_compressed_when_ffmpeg_is_installed(): void
    {
        if (! MediaOptimizer::available()) {
            $this->markTestSkipped('ffmpeg is not installed here.');
        }

        $wav = sys_get_temp_dir().'/rihla-test-tone.wav';
        Process::run([config('cms.ffmpeg'), '-y', '-loglevel', 'error', '-f', 'lavfi', '-i', 'sine=frequency=440:duration=2', $wav])->throw();

        $m4a = MediaOptimizer::audio($wav);

        $this->assertNotNull($m4a);
        $this->assertStringEndsWith('.m4a', $m4a);
        $this->assertLessThan(filesize($wav), filesize($m4a));
        @unlink($wav);
        @unlink($m4a);
    }

    // ── Quiz types ──────────────────────────────────────────────────────

    public function test_every_question_type_is_graded_on_the_server(): void
    {
        $quiz = $this->lesson->quiz;
        $make = fn (string $type, array $options, int $correct = 0) => $quiz->questions()->create([
            'type' => $type, 'question' => ['am' => $type], 'options' => ['am' => $options], 'correct_index' => $correct, 'points' => 5, 'order' => 1,
        ]);
        $choice = $make('choice', ['ሀ', 'ለ'], 1);
        $truth = $make('true_false', [], 1);
        $order = $make('order', ['አንድ', 'ሁለት', 'ሦስት']);
        $match = $make('match', [['ሶላት', 'ጸሎት'], ['ሶም', 'ጾም']]);

        $this->actingAs($this->learner())
            ->postJson('/api/v1/lessons/'.$this->lesson->id.'/quiz/submit', ['answers' => [
                ['question_id' => $choice->id, 'selected_index' => 1], // older app versions
                ['question_id' => $truth->id, 'answer' => 1],
                ['question_id' => $order->id, 'answer' => [0, 1, 2]],
                ['question_id' => $match->id, 'answer' => [1, 0]],     // swapped: wrong
            ]])
            ->assertOk()
            ->assertJsonPath('score_percent', 75)
            ->assertJsonPath('results.2.correct', true)
            ->assertJsonPath('results.3.correct', false);

        // The app gets True/False in the learner's language, and the type to draw.
        $questions = $this->getJson('/api/v1/lessons/'.$this->lesson->id)->json('data.quiz.questions');
        $this->assertSame('true_false', $questions[1]['type']);
        $this->assertSame([__('True', [], 'am'), __('False', [], 'am')], $questions[1]['options']);
    }

    public function test_pasted_text_becomes_questions_of_every_type(): void
    {
        $parsed = QuestionParser::parse(<<<'TXT'
            1. How many times do you wash your face?
            A) Once
            B) Three times
            ANSWER: B
            WHY: The Prophet ﷺ washed three times.

            ውዱእ በእንቅልፍ ይፈርሳል።
            መልስ: እውነት

            ORDER: Put the steps in order
            - Intention
            - Hands
            - Mouth

            MATCH: Match the words
            Salah = Prayer
            Sawm = Fasting
            TXT);

        $this->assertSame([], $parsed['errors']);
        $this->assertSame(['choice', 'true_false', 'order', 'match'], array_column($parsed['questions'], 'type'));
        $this->assertSame('How many times do you wash your face?', $parsed['questions'][0]['question']);
        $this->assertSame(1, $parsed['questions'][0]['correct_index']);
        $this->assertSame('The Prophet ﷺ washed three times.', $parsed['questions'][0]['explanation']);
        $this->assertSame(0, $parsed['questions'][1]['correct_index']);
        $this->assertSame(['Intention', 'Hands', 'Mouth'], $parsed['questions'][2]['options']);
        $this->assertSame([['Salah', 'Prayer'], ['Sawm', 'Fasting']], $parsed['questions'][3]['options']);
    }

    public function test_paste_mistakes_are_explained_per_question(): void
    {
        $parsed = QuestionParser::parse("Question one?\nA) x\nB) y\n\nQuestion two?\nA) x\nB) y\nANSWER: D");

        $this->assertCount(2, $parsed['errors']);
        $this->assertStringContainsString('Question 1', $parsed['errors'][0]);
        $this->assertStringContainsString('ANSWER', $parsed['errors'][0]);
        $this->assertStringContainsString('A to B', $parsed['errors'][1]);
    }

    public function test_admin_pastes_questions_into_the_quiz(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        Livewire::test(QuestionsRelationManager::class, ['ownerRecord' => $this->lesson, 'pageClass' => EditLesson::class])
            ->callTableAction('paste', data: ['text' => "Q1?\nA) a\nB) b\nANSWER: A\n\nQ2.\nANSWER: FALSE"])
            ->assertHasNoTableActionErrors();

        $this->assertSame(['choice', 'true_false'], Question::orderBy('order')->pluck('type')->all());
        $this->assertSame([1, 2], Question::orderBy('order')->pluck('order')->all());
    }

    public function test_admin_writes_an_order_question_and_a_match_question(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Repeater::fake();

        $manager = Livewire::test(QuestionsRelationManager::class, ['ownerRecord' => $this->lesson, 'pageClass' => EditLesson::class]);
        $manager->callTableAction(CreateAction::class, data: ['type' => 'order', 'question' => 'Order', 'steps' => [['item' => 'a'], ['item' => 'b'], ['item' => 'c']]])
            ->assertHasNoTableActionErrors();
        $manager->callTableAction(CreateAction::class, data: ['type' => 'match', 'question' => 'Match', 'pairs' => [['left' => 'x', 'right' => '1'], ['left' => 'y', 'right' => '2'], ['left' => 'z', 'right' => '3']]])
            ->assertHasNoTableActionErrors();

        [$order, $match] = Question::orderBy('order')->get();
        $this->assertSame(['a', 'b', 'c'], $order->getTranslation('options', 'am'));
        $this->assertSame([['x', '1'], ['y', '2'], ['z', '3']], $match->getTranslation('options', 'am'));
        $this->assertSame(['pairs' => [['left' => 'x', 'right' => '1'], ['left' => 'y', 'right' => '2']]], array_intersect_key(
            QuestionsRelationManager::fromRecord(['type' => 'match', 'options' => [['x', '1'], ['y', '2']]]), ['pairs' => 0]));
    }

    // ── Phone preview ───────────────────────────────────────────────────

    public function test_the_phone_preview_shows_unsaved_changes(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'editor']));
        $this->lesson->update(['content' => ['am' => [['type' => 'paragraph', 'text' => 'ቀድሞ']]]]);

        $page = Livewire::test(EditLesson::class, ['record' => $this->lesson->getRouteKey()])
            ->fillForm(['title' => 'አዲስ ርዕስ']);

        $payload = $page->instance()->previewPayload();
        $this->assertSame('አዲስ ርዕስ', $payload['title']);
        $this->assertSame('ቀድሞ', $payload['blocks'][0]['text']);

        $this->get('/app/admin-preview')->assertOk();
        $this->actingAs($this->learner())->get('/app/admin-preview')->assertForbidden();
    }
}
