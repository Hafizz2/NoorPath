<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AnnouncementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->getTranslation('title', app()->getLocale()),
            'image' => $this->image_url,
            'caption' => $this->getTranslation('body', app()->getLocale()),
            'published_at' => $this->published_at,
        ];
    }
}
