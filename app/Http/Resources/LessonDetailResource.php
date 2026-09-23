<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LessonDetailResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $progress = $this->progress->first();

        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'title' => $this->getTranslation('title', app()->getLocale()),
            'summary' => $this->getTranslation('summary', app()->getLocale()),
            'cover_image_url' => $this->cover_image_url,
            'content' => $this->resolveContentBlocks($this->getTranslation('content', app()->getLocale())),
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
        $ids = \App\Models\Lesson::query()
            ->join('levels', 'levels.id', '=', 'lessons.level_id')
            ->where('levels.path_id', $this->level->path_id)
            ->where('lessons.is_published', true)
            ->where('levels.is_published', true)
            ->orderBy('levels.order')
            ->orderBy('lessons.order')
            ->pluck('lessons.id');

        $position = $ids->search($this->id);

        return $position === false ? null : $position + 1;
    }

    /**
     * Content blocks store media (hero/image/video/step images, ...) as a
     * disk-relative path from Filament's FileUpload; resolve any `url` or
     * `image`/`poster` field into an absolute URL, while leaving
     * already-absolute URLs (bundled assets, YouTube/Vimeo) untouched.
     */
    private function resolveContentBlocks($content): array
    {
        if (! is_array($content)) {
            return [];
        }

        return array_map(function ($block) {
            foreach (['url', 'image', 'poster'] as $key) {
                if (isset($block[$key]) && is_string($block[$key])) {
                    $block[$key] = $this->resource->resolveMediaUrl($block[$key]);
                }
            }

            return $block;
        }, $content);
    }
}
