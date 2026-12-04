<?php

namespace App\Services;

use App\Exceptions\ActionRejected;
use App\Http\Resources\ChecklistItemResource;
use App\Http\Resources\CommentResource;
use App\Http\Resources\CommunityPostResource;
use App\Models\ChecklistItem;
use App\Models\Comment;
use App\Models\CommunityPost;
use App\Models\ContentReport;
use App\Models\Lesson;
use App\Models\PostLike;
use App\Models\User;
use App\Models\UserBlock;
use App\Models\UserChecklistLog;
use App\Models\UserLessonProgress;
use App\Support\LocalDay;
use Carbon\CarbonInterface;
use Illuminate\Support\Str;

/**
 * What a learner can do, in one place: the web app's endpoints and the phone
 * app's POST /sync both call these, so an action counts the same however it
 * arrives. $day is the learner's day an offline action was made on (null:
 * now). Refusals throw ActionRejected (a 422 with a message for the learner).
 */
class LearnerActions
{
    public const MAX_CUSTOM_HABITS = 10;

    public const POST_TAGS = ['My story', 'Milestone', 'Question'];

    public function __construct(private GamificationService $gamification) {}

    public function completeLesson(User $user, Lesson $lesson, ?CarbonInterface $day = null): array
    {

        $progress = UserLessonProgress::firstOrNew(['user_id' => $user->id, 'lesson_id' => $lesson->id]);
        $alreadyCompleted = $progress->exists && $progress->completed_at !== null;

        $progress->completed_at = $progress->completed_at ?? $this->moment($day);
        $progress->save();

        if (! $alreadyCompleted) {
            $this->gamification->awardPoints($user, $lesson->points, 'lesson', $lesson->id, "Completed lesson: {$lesson->slug}", $day);
        } else {
            // Reading a lesson again still counts as learning today.
            $this->gamification->recordActivity($user, $day);
        }

        return ['message' => __('Lesson marked complete.'), 'points_awarded' => $alreadyCompleted ? 0 : $lesson->points];
    }

    /**
     * The learner read a lesson to the end (its quiz may come later): that
     * counts for today's streak, without points.
     */
    public function readLesson(User $user, Lesson $lesson, ?CarbonInterface $day = null): array
    {
        $this->gamification->recordActivity($user, $day);

        return ['streak_days' => $user->refresh()->currentStreak()];
    }

    /**
     * Grades the answers on the server (the phone graded them too, but only
     * this counts). Passing once is kept for good.
     *
     * @param  array<int, array{question_id: int, answer?: mixed, selected_index?: int}>  $answers
     */
    public function submitQuiz(User $user, Lesson $lesson, array $answers, ?CarbonInterface $day = null): array
    {
        $lesson->loadMissing('quiz.questions');

        if (! $lesson->quiz) {
            throw new ActionRejected(__('This lesson has no quiz.'), 404);
        }

        $questions = $lesson->quiz->questions->keyBy('id');
        $totalPoints = $questions->sum('points');
        $earnedPoints = 0;
        $results = [];

        foreach ($answers as $answer) {
            $question = $questions->get($answer['question_id'] ?? null);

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

        $progress = UserLessonProgress::firstOrNew(['user_id' => $user->id, 'lesson_id' => $lesson->id]);
        $alreadyPassed = $progress->exists && $progress->quiz_passed;

        $progress->quiz_score_percent = $scorePercent;
        // What they picked, for "Review" (question id => answer).
        $progress->quiz_answers = collect($answers)
            ->filter(fn ($a) => $questions->has($a['question_id'] ?? null))
            ->mapWithKeys(fn ($a) => [(string) $a['question_id'] => $a['answer'] ?? $a['selected_index'] ?? null])
            ->all();
        $progress->quiz_passed = $passed || $progress->quiz_passed;
        $progress->completed_at = $progress->completed_at ?? ($passed ? $this->moment($day) : null);
        $progress->save();

        if ($passed && ! $alreadyPassed) {
            $this->gamification->awardPoints($user, $earnedPoints, 'quiz', $lesson->quiz->id, "Passed quiz for lesson: {$lesson->slug}", $day);
        } else {
            // Any quiz attempt counts as learning today.
            $this->gamification->recordActivity($user, $day);
        }

        $user->refresh();

        return [
            'score_percent' => $scorePercent,
            'passed' => $passed,
            'points_awarded' => ($passed && ! $alreadyPassed) ? $earnedPoints : 0,
            'gems_awarded' => ($passed && ! $alreadyPassed) ? max(1, intdiv($earnedPoints, 2)) : 0,
            'gems_total' => $user->gems_total,
            'streak_days' => $user->currentStreak(),
            'results' => $results,
        ];
    }

    /**
     * Sets a daily task to done / not done for a day. With $completed null it
     * flips (the web app's tap). $maxDaysBack: how old a day may still be
     * changed (7 on the web, 30 for actions synced from the phone).
     */
    public function setChecklist(User $user, ChecklistItem $item, ?CarbonInterface $day, ?bool $completed, int $maxDaysBack = 7): array
    {
        // Shared tasks, or the learner's own habits — never someone else's.
        if (! $item->is_active || ($item->user_id !== null && $item->user_id !== $user->id)) {
            throw new ActionRejected(__('Not found.'), 404);
        }

        $today = LocalDay::today();
        $date = $day ? LocalDay::parse($day->toDateString()) : $today;
        if ($date->gt($today) || $date->lt($today->copy()->subDays($maxDaysBack))) {
            throw new ActionRejected(__('That day can no longer be changed.'));
        }

        $log = UserChecklistLog::where(['user_id' => $user->id, 'checklist_item_id' => $item->id, 'log_date' => $date])->first();

        if ($completed !== null && $completed === (bool) $log) {
            return ['completed' => (bool) $log, 'date' => $date->toDateString()];
        }

        if ($log) {
            $log->delete();
            // Gems go back too, or ticking and un-ticking would mint gems.
            $this->gamification->revokePoints($user, $item->points, 'checklist', $item->id, "Un-checked: {$item->slug}");

            return ['completed' => false, 'date' => $date->toDateString()];
        }

        UserChecklistLog::create([
            'user_id' => $user->id,
            'checklist_item_id' => $item->id,
            'log_date' => $date,
            'completed_at' => $this->moment($day),
        ]);

        $this->gamification->awardPoints($user, $item->points, 'checklist', $item->id, "Checked: {$item->slug}", $day ? $date : null);

        return ['completed' => true, 'date' => $date->toDateString(), 'points_awarded' => $item->points];
    }

    public function createHabit(User $user, string $title): ChecklistItem
    {
        // Each habit earns points every day; a cap keeps that honest.
        if (ChecklistItem::where('user_id', $user->id)->where('is_active', true)->count() >= self::MAX_CUSTOM_HABITS) {
            throw new ActionRejected(__('You can have up to :count of your own habits.', ['count' => self::MAX_CUSTOM_HABITS]));
        }

        return ChecklistItem::create([
            'slug' => 'custom-'.$user->id.'-'.Str::random(8),
            'type' => 'habit',
            'icon' => 'star',
            // The user's own words, shown whatever language they switch to.
            'title' => collect(config('cms.locales'))->mapWithKeys(fn ($locale) => [$locale => $title])->all(),
            'points' => 5,
            'order' => 999,
            'is_active' => true,
            'is_custom' => true,
            'user_id' => $user->id,
        ]);
    }

    /**
     * Removes one of the learner's own habits. It is switched off rather than
     * deleted, so the points and days it already earned stay as they were.
     */
    public function deleteHabit(User $user, ChecklistItem $item): array
    {
        if ($item->user_id !== $user->id) {
            throw new ActionRejected(__('Not found.'), 404);
        }

        $item->forceFill(['is_active' => false])->save();

        return ['deleted' => true, 'item_id' => $item->id];
    }

    /** New posts wait for a moderator before anyone else sees them. */
    public function createPost(User $user, array $data): CommunityPost
    {
        $post = $user->communityPosts()->create([
            'title' => $data['title'] ?? null,
            'body' => $data['body'],
            'tag' => $data['tag'] ?? null,
            'status' => 'pending',
        ]);
        $post->setRelation('user', $user);
        $post->loadCount('likes');

        return $post;
    }

    /** Only while replies are switched on (config cms.community_replies). */
    public function createComment(User $user, CommunityPost $post, string $body): Comment
    {
        if (! config('cms.community_replies')) {
            throw new ActionRejected(__('Not found.'), 404);
        }

        $this->ensureVisiblePost($user, $post);

        $comment = $post->comments()->create(['user_id' => $user->id, 'body' => $body, 'status' => 'approved']);
        $comment->setRelation('user', $user);

        return $comment;
    }

    /** $liked null flips the like (the web app's tap); true/false sets it. */
    public function setLike(User $user, CommunityPost $post, ?bool $liked = null): array
    {
        $this->ensureVisiblePost($user, $post);

        $like = PostLike::where('community_post_id', $post->id)->where('user_id', $user->id)->first();
        $want = $liked ?? ! $like;

        if ($want && ! $like) {
            PostLike::create(['community_post_id' => $post->id, 'user_id' => $user->id]);
        } elseif (! $want && $like) {
            $like->delete();
        }

        return ['liked' => $want];
    }

    /** Reporting the same thing twice keeps one report (with the latest reason). */
    public function report(User $user, CommunityPost|Comment $content, string $reason, ?string $details = null): ContentReport
    {
        if ($content->user_id === $user->id) {
            throw new ActionRejected(__('You cannot report your own post.'));
        }

        return ContentReport::updateOrCreate(
            ['reporter_id' => $user->id, 'reportable_type' => $content->getMorphClass(), 'reportable_id' => $content->getKey()],
            ['reason' => $reason, 'details' => $details, 'status' => 'open', 'handled_by' => null, 'handled_at' => null],
        );
    }

    public function setBlock(User $user, User $other, bool $blocked = true): array
    {
        if ($other->id === $user->id) {
            throw new ActionRejected(__('You cannot block yourself.'));
        }

        if ($blocked) {
            UserBlock::firstOrCreate(['user_id' => $user->id, 'blocked_user_id' => $other->id]);
        } else {
            UserBlock::where(['user_id' => $user->id, 'blocked_user_id' => $other->id])->delete();
        }

        return ['user_id' => $other->id, 'blocked' => $blocked];
    }

    public static function postResource(CommunityPost $post): CommunityPostResource
    {
        return new CommunityPostResource($post);
    }

    public static function commentResource(Comment $comment): CommentResource
    {
        return new CommentResource($comment);
    }

    public static function habitResource(ChecklistItem $item): ChecklistItemResource
    {
        return new ChecklistItemResource($item);
    }

    private function ensureVisiblePost(User $user, CommunityPost $post): void
    {
        if ($post->status !== 'approved' && $post->user_id !== $user->id) {
            throw new ActionRejected(__('Not found.'), 404);
        }
    }

    /** When it happened: noon of the learner's day for an offline action, otherwise now. */
    private function moment(?CarbonInterface $day)
    {
        return $day && $day->toDateString() !== LocalDay::today()->toDateString()
            ? LocalDay::parse($day->toDateString())->setTime(12, 0)->utc()
            : now();
    }
}
