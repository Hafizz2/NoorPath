<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LessonSummaryResource extends JsonResource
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
            'status' => $this->status,
            'node_type' => $this->node_type,
            'points' => $this->points,
            'has_quiz' => $this->relationLoaded('quiz') ? $this->quiz !== null : null,
            'completed' => $progress?->completed_at !== null,
            'quiz_score_percent' => $progress?->quiz_score_percent,
        ];
    }
}
