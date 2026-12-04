<?php

namespace App\Http\Resources;

use App\Models\Lesson;
use App\Support\ArticleContent;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

class LessonDetailResource extends JsonResource
{
    private ?Collection $pathLessonIds = null;

    public function toArray(Request $request): array
    {
        $progress = $this->progress->first();

        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'title' => $this->getTranslation('title', app()->getLocale()),
            'summary' => $this->getTranslation('summary', app()->getLocale()),
            'cover_image_url' => $this->cover_image_url,
            'content' => ArticleContent::forApi($this->getTranslation('content', app()->getLocale())),
            'status' => $this->status,
            'points' => $this->points,
            'level' => [
                'id' => $this->level->id,
                'slug' => $this->level->slug,
                'title' => $this->level->getTranslation('title', app()->getLocale()),
                'path' => [
                    'id' => $this->level->path->id,
                    'slug' => $this->level->path->slug,
                    'title' => $this->level->path->getTranslation('title', app()->getLocale()),
                ],
            ],
            'position_in_path' => $this->positionInPath(),
            'next_lesson' => $this->nextLesson(),
            'quiz' => $this->quiz ? [
                'id' => $this->quiz->id,
                'pass_percent' => $this->quiz->pass_percent,
                'questions' => QuestionPublicResource::collection($this->quiz->questions),
            ] : null,
            'progress' => [
                'completed' => $progress?->completed_at !== null,
                'completed_at' => $progress?->completed_at,
                'quiz_score_percent' => $progress?->quiz_score_percent,
                'quiz_passed' => $progress?->quiz_passed ?? false,
                // Their last answers (question id => answer), for "Review the quiz".
                'quiz_answers' => $progress?->quiz_answers ? (object) $progress->quiz_answers : null, // an object: resources would renumber a list
            ],
        ];
    }

    /**
     * This lesson's 1-based position among all published lessons in its
     * path, in Level/Lesson order — the "Level 7" number shown in the
     * quiz header and on the journey map.
     */
    private function positionInPath(): ?int
    {
        $position = $this->pathLessonIds()->search($this->id);

        return $position === false ? null : $position + 1;
    }

    /** The lesson after this one in the path, shown as "Up next" under the article. */
    private function nextLesson(): ?array
    {
        $ids = $this->pathLessonIds();
        $position = $ids->search($this->id);
        $next = $position === false ? null : Lesson::find($ids->get($position + 1));

        return $next ? ['id' => $next->id, 'title' => $next->getTranslation('title', app()->getLocale())] : null;
    }

    private function pathLessonIds(): Collection
    {
        return $this->pathLessonIds ??= Lesson::query()
            ->join('levels', 'levels.id', '=', 'lessons.level_id')
            ->where('levels.path_id', $this->level->path_id)
            ->where('lessons.is_published', true)
            ->where('levels.is_published', true)
            ->orderBy('levels.order')
            ->orderBy('lessons.order')
            ->pluck('lessons.id');
    }
}
