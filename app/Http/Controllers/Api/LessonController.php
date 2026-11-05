<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\LessonDetailResource;
use App\Models\Lesson;
use App\Models\Question;
use App\Models\UserLessonProgress;
use App\Services\GamificationService;
use Illuminate\Http\Request;

class LessonController extends Controller
{
    public function __construct(private GamificationService $gamification) {}

    public function show(Request $request, Lesson $lesson)
    {
        $userId = $request->user()?->id;

        $lesson->load([
            'level.path',
            'quiz.questions',
            'progress' => fn ($q) => $q->where('user_id', $userId),
        ]);

        return new LessonDetailResource($lesson);
    }

    public function complete(Request $request, Lesson $lesson)
    {
        $user = $request->user();

        $progress = UserLessonProgress::firstOrNew([
            'user_id' => $user->id,
            'lesson_id' => $lesson->id,
        ]);

        $alreadyCompleted = $progress->exists && $progress->completed_at !== null;

        $progress->completed_at = $progress->completed_at ?? now();
        $progress->save();

        if (! $alreadyCompleted) {
            $this->gamification->awardPoints($user, $lesson->points, 'lesson', $lesson->id, "Completed lesson: {$lesson->slug}");
        }

        return response()->json(['message' => __('Lesson marked complete.'), 'points_awarded' => $alreadyCompleted ? 0 : $lesson->points]);
    }

    /**
     * Per-question "Check answer" used by the sequential quiz screen: reveals
     * correctness and the explanation immediately, without awarding points or
     * persisting progress (that happens once, for the whole attempt, in
     * submitQuiz below).
     */
    public function checkAnswer(Request $request, Question $question)
    {
        $data = $request->validate([
            'answer' => ['required_without:selected_index'],
            'selected_index' => ['nullable', 'integer'], // older app versions
        ]);

        $correct = $question->isCorrect($data['answer'] ?? $data['selected_index']);

        return response()->json([
            'correct' => $correct,
            'correct_index' => $question->correct_index,
            'explanation' => $question->getTranslation('explanation', app()->getLocale()),
        ]);
    }

    public function submitQuiz(Request $request, Lesson $lesson)
    {
        $lesson->load('quiz.questions');

        if (! $lesson->quiz) {
            return response()->json(['message' => __('This lesson has no quiz.')], 404);
        }

        $data = $request->validate([
            'answers' => ['required', 'array'],
            'answers.*.question_id' => ['required', 'integer'],
            // A position, or a list of positions for order/match questions;
            // answers queued offline by older app versions send selected_index.
            'answers.*.answer' => ['nullable'],
            'answers.*.selected_index' => ['nullable', 'integer'],
        ]);

        $questions = $lesson->quiz->questions->keyBy('id');
        $totalPoints = $questions->sum('points');
        $earnedPoints = 0;
        $results = [];

        foreach ($data['answers'] as $answer) {
            $question = $questions->get($answer['question_id']);

            if (! $question) {
                continue;
            }

            $correct = $question->isCorrect($answer['answer'] ?? $answer['selected_index'] ?? null);
            $earnedPoints += $correct ? $question->points : 0;

            $results[] = [
                'question_id' => $question->id,
                'correct' => $correct,
                'correct_index' => $question->correct_index,
                'explanation' => $question->getTranslation('explanation', app()->getLocale()),
            ];
        }

        $scorePercent = $totalPoints > 0 ? (int) round(($earnedPoints / $totalPoints) * 100) : 0;
        $passed = $scorePercent >= $lesson->quiz->pass_percent;

        $user = $request->user();

        $progress = UserLessonProgress::firstOrNew([
            'user_id' => $user->id,
            'lesson_id' => $lesson->id,
        ]);

        $alreadyPassed = $progress->exists && $progress->quiz_passed;

        $progress->quiz_score_percent = $scorePercent;
        $progress->quiz_passed = $passed || $progress->quiz_passed;
        $progress->completed_at = $progress->completed_at ?? ($passed ? now() : null);
        $progress->save();

        if ($passed && ! $alreadyPassed) {
            $this->gamification->awardPoints($user, $earnedPoints, 'quiz', $lesson->quiz->id, "Passed quiz for lesson: {$lesson->slug}");
        }

        return response()->json([
            'score_percent' => $scorePercent,
            'passed' => $passed,
            'points_awarded' => ($passed && ! $alreadyPassed) ? $earnedPoints : 0,
            'gems_awarded' => ($passed && ! $alreadyPassed) ? max(1, intdiv($earnedPoints, 2)) : 0,
            'gems_total' => $user->gems_total,
            'streak_days' => $user->currentStreak(),
            'results' => $results,
        ]);
    }
}
