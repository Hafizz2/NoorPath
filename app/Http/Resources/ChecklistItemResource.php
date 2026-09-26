<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ChecklistItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'type' => $this->type,
            'icon' => $this->icon,
            'is_custom' => (bool) $this->is_custom,
            'title' => $this->getTranslation('title', app()->getLocale()),
            'description' => $this->getTranslation('description', app()->getLocale()),
            'points' => $this->points,
            'completed_today' => (bool) ($this->today_log_count ?? 0),
            'lesson' => $this->whenLoaded('lesson', fn () => $this->lesson ? [
                'id' => $this->lesson->id,
                'title' => $this->lesson->getTranslation('title', app()->getLocale()),
            ] : null),
            // Where the "Read" button beside the task goes, if anywhere.
            'read_url' => $this->readUrl(),
        ];
    }

    private function readUrl(): ?string
    {
        if ($this->relationLoaded('guide') && $this->guide?->is_published) {
            return route('guides.show', $this->guide, absolute: false);
        }

        if ($this->relationLoaded('lesson') && $this->lesson?->is_published) {
            return route('lessons.show', $this->lesson, absolute: false);
        }

        return null;
    }
}
