<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\LessonDetailResource;
use App\Models\Lesson;
use App\Models\Question;
use App\Services\LearnerActions;
use Illuminate\Http\Request;

class LessonController extends Controller
{
    public function __construct(private LearnerActions $actions) {}

    public function show(Request $request, Lesson $lesson)
    {
        $userId = ($request->user() ?? $request->user('sanctum'))?->id; // web session, or an app token

        $lesson->load([
            'level.path',
            'quiz.questions',
            'progress' => fn ($q) => $q->where('user_id', $userId),
        ]);

        return new LessonDetailResource($lesson);
    }

    public function complete(Request $request, Lesson $lesson)
    {
        return response()->json($this->actions->completeLesson($request->user(), $lesson));
    }

    /** Read to the end: counts for today's streak (see LearnerActions::readLesson). */
    public function read(Request $request, Lesson $lesson)
    {
        abort_unless($lesson->is_published, 404);

        return response()->json($this->actions->readLesson($request->user(), $lesson));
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
        if (! $lesson->quiz()->exists()) {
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

        return response()->json($this->actions->submitQuiz($request->user(), $lesson, $data['answers']));
    }
}
