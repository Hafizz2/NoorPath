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
            'type' => $this->type ?? 'choice',
            'question' => $this->getTranslation('question', app()->getLocale()),
            'options' => $this->type === 'true_false'
                ? [__('True'), __('False')]
                : array_values((array) $this->getTranslation('options', app()->getLocale())),
            'option_images' => $this->type === 'image_choice' ? $this->option_image_urls : [],
            'image_url' => $this->image_url,
            'audio_url' => $this->audio_url,
            'note_text' => $this->note_text,
            'note_citation' => $this->note_citation,
            'points' => $this->points,
            // Sent with the lesson so the quiz can be checked on the phone, even offline.
            // The server still grades the submitted answers itself (quiz/submit).
            'correct_index' => $this->correct_index,
            'explanation' => $this->getTranslation('explanation', app()->getLocale()),
        ];
    }
}
