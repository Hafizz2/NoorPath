<?php

namespace App\Http\Resources;

use App\Models\Guide;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GuideSummaryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'title' => $this->getTranslation('title', app()->getLocale()),
            'summary' => $this->getTranslation('summary', app()->getLocale()),
            'category' => $this->category,
            'category_label' => Guide::categories()[$this->category] ?? $this->category,
            'cover_image_url' => $this->cover_image_url,
            'step_count' => $this->stepCount(),
            'is_featured' => $this->is_featured,
        ];
    }
}
