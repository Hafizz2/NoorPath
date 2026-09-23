<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class QuestionPublicResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'question' => $this->getTranslation('question', app()->getLocale()),
            'options' => $this->getTranslation('options', app()->getLocale()),
            'image_url' => $this->image_url,
            'note_text' => $this->note_text,
            'note_citation' => $this->note_citation,
            'points' => $this->points,
        ];
    }
}
