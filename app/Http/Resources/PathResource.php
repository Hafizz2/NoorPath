<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PathResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'title' => $this->getTranslation('title', app()->getLocale()),
            'description' => $this->getTranslation('description', app()->getLocale()),
            'cover_image_url' => $this->cover_image_url,
            'icon' => $this->icon,
            'color' => $this->color,
            'order' => $this->order,
            'levels' => LevelResource::collection($this->whenLoaded('levels')),
            // On the journey map: where to go once this journey is finished.
            'next_path' => $this->when($this->relationLoaded('levels'), fn () => ($next = $this->resource->nextPublished()) ? [
                'id' => $next->id,
                'title' => $next->getTranslation('title', app()->getLocale()),
                'cover_image_url' => $next->cover_image_url,
            ] : null),
        ];
    }
}
