<?php

namespace Tests\Feature;

use App\Filament\Resources\LessonResource\Pages\EditLesson;
use App\Filament\Resources\LessonResource\RelationManagers\QuestionsRelationManager;
use App\Filament\Widgets\NewestMembers;
use App\Filament\Widgets\SignupsChart;
use App\Filament\Widgets\StatsOverview;
use App\Models\CommunityPost;
use App\Models\Lesson;
use App\Models\Path;
use App\Models\Question;
use App\Models\User;
use Filament\Forms\Components\Repeater;
use Filament\Tables\Actions\CreateAction;
use Filament\Tables\Actions\EditAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class QuizAdminDashboardTermsTest extends TestCase
{
    use RefreshDatabase;

    private function lesson(): Lesson
    {
        $path = Path::create(['slug' => 'p', 'title' => ['en' => 'Faith'], 'order' => 1, 'is_published' => true]);
        $level = $path->levels()->create(['slug' => 'l', 'title' => ['en' => 'Basics'], 'order' => 1, 'is_published' => true]);

        return $level->lessons()->create(['slug' => 'wudu', 'title' => ['en' => 'Wudu'], 'points' => 10, 'order' => 1, 'is_published' => true]);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    public function test_admin_adds_a_question_with_answers_correct_choice_and_explanation(): void
    {
        $lesson = $this->lesson();
        $this->actingAs($this->admin());
        Repeater::fake(); // answer rows get keys 0,1,2 instead of random ids

        Livewire::test(QuestionsRelationManager::class, ['ownerRecord' => $lesson, 'pageClass' => EditLesson::class])
            ->assertSuccessful()
            ->callTableAction(CreateAction::class, data: [
                'question' => 'How many times do you wash your face?',
                'options' => [['answer' => 'Once'], ['answer' => 'Three times'], ['answer' => 'Seven times']],
                'correct_index' => 1,
                'explanation' => 'The Prophet ﷺ usually washed three times.',
                'points' => 5,
            ])
            ->assertHasNoTableActionErrors();

        $question = Question::sole();
        $this->assertSame($lesson->quiz->id, $question->quiz_id);
        $this->assertSame(['Once', 'Three times', 'Seven times'], array_values($question->getTranslation('options', 'am')));
        $this->assertSame(1, $question->correct_index);
        $this->assertSame(1, $question->order);

        // It reaches the app's quiz, and "check answer" knows the right one.
        $this->getJson('/api/v1/lessons/'.$lesson->id)->assertJsonPath('data.quiz.questions.0.question', 'How many times do you wash your face?');
        $this->actingAs(User::factory()->create(['phone' => '0911', 'city_id' => $this->cityId('Adama'), 'muslim_since' => today()]))
            ->postJson("/api/v1/questions/{$question->id}/check", ['selected_index' => 1])
            ->assertJsonPath('correct', true)
            ->assertJsonPath('explanation', 'The Prophet ﷺ usually washed three times.');
    }

    public function test_admin_can_change_the_correct_answer(): void
    {
        $lesson = $this->lesson();
        $question = $lesson->quiz->questions()->create(['question' => ['am' => 'Q'], 'options' => ['am' => ['A', 'B']], 'correct_index' => 0, 'points' => 5, 'order' => 1]);
        $this->actingAs($this->admin());

        Livewire::test(QuestionsRelationManager::class, ['ownerRecord' => $lesson, 'pageClass' => EditLesson::class])
            ->callTableAction(EditAction::class, $question, data: ['correct_index' => 1])
            ->assertHasNoTableActionErrors();

        $this->assertSame(1, $question->fresh()->correct_index);
        $this->assertSame(['A', 'B'], array_values($question->fresh()->getTranslation('options', 'am')));
    }

    public function test_a_question_needs_filled_answers_and_a_correct_choice(): void
    {
        $lesson = $this->lesson();
        $this->actingAs($this->admin());
        Repeater::fake();

        Livewire::test(QuestionsRelationManager::class, ['ownerRecord' => $lesson, 'pageClass' => EditLesson::class])
            ->callTableAction(CreateAction::class, data: ['question' => 'Q', 'options' => [['answer' => 'Yes'], ['answer' => 'No'], ['answer' => '']], 'correct_index' => null])
            ->assertHasTableActionErrors(['options.2.answer' => 'required', 'correct_index' => 'required']);

        $this->assertSame(0, Question::count());
    }

    public function test_lessons_are_in_the_admin_menu_with_their_quiz_tab(): void
    {
        $lesson = $this->lesson();
        $this->actingAs($this->admin());

        $this->get('/admin/lessons')->assertOk()->assertSee('Quiz questions');
        $this->get("/admin/lessons/{$lesson->id}/edit")->assertOk()->assertSee('Quiz questions')->assertSee('Pass mark');
    }

    public function test_dashboard_shows_the_numbers_that_matter(): void
    {
        $author = User::factory()->create();
        CommunityPost::create(['user_id' => $author->id, 'body' => 'Pending story', 'status' => 'pending']);
        $this->lesson();

        $this->actingAs($this->admin())->get('/admin')->assertOk()->assertDontSee('filamentphp.com', false);

        // Widgets load lazily on the page, so render them directly.
        Livewire::test(StatsOverview::class)->assertSee('Posts to review')->assertSee('Lessons without a quiz')->assertSee('Waiting for approval');
        Livewire::test(SignupsChart::class)->assertOk();
        Livewire::test(NewestMembers::class)->assertSee($author->name);
    }

    public function test_quizzes_have_no_hearts(): void
    {
        $lesson = $this->lesson();
        $lesson->quiz->questions()->create(['question' => ['am' => 'Q'], 'options' => ['am' => ['A', 'B']], 'correct_index' => 0, 'points' => 5, 'order' => 1]);
        $user = User::factory()->create(['phone' => '0911', 'city_id' => $this->cityId('Adama'), 'muslim_since' => today()]);

        $this->actingAs($user)->postJson('/api/v1/me/hearts/lose')->assertNotFound();

        // Retrying after failing is always allowed.
        foreach ([1, 1, 0] as $answer) {
            $res = $this->actingAs($user)->postJson("/api/v1/lessons/{$lesson->id}/quiz/submit", ['answers' => [['question_id' => Question::first()->id, 'selected_index' => $answer]]])
                ->assertOk()
                ->assertJsonMissingPath('hearts_current');
        }
        $res->assertJsonPath('passed', true);
    }

    public function test_signup_links_to_the_terms_page(): void
    {
        $this->get('/app/register')->assertSee(route('terms'), false)->assertSee('target="_blank"', false);

        $this->get('/app/terms')->assertOk()->assertSee('የአጠቃቀም ውሎች እና የግላዊነት ፖሊሲ');
        $this->get('/app/terms')->assertSee('የምንሰበስበው መረጃ');
    }
}
