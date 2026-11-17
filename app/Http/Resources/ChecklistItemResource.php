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

    /** A path inside the app ("/guides/wudu"), like the search index's: the web app puts /app in front (noorUrl), the phone app opens its own screen. */
    private function readUrl(): ?string
    {
        if ($this->relationLoaded('guide') && $this->guide?->is_published) {
            return '/guides/'.$this->guide->getRouteKey();
        }

        if ($this->relationLoaded('lesson') && $this->lesson?->is_published) {
            return '/lessons/'.$this->lesson->getRouteKey();
        }

        return null;
    }
}
