<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Translatable\HasTranslations;

class Question extends Model
{
    use HasFactory, HasTranslations;

    public array $translatable = ['question', 'options', 'explanation'];

    protected $fillable = [
        'quiz_id',
        'question',
        'options',
        'image',
        'note_text',
        'note_citation',
        'correct_index',
        'explanation',
        'points',
        'order',
    ];

    protected function casts(): array
    {
        return [
            'question' => 'array',
            'options' => 'array',
            'explanation' => 'array',
        ];
    }

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    public function getImageUrlAttribute(): ?string
    {
        if (! $this->image) {
            return null;
        }

        if (str_starts_with($this->image, 'http')) {
            return $this->image;
        }

        if (str_starts_with($this->image, 'images/')) {
            return asset($this->image);
        }

        return \Illuminate\Support\Facades\Storage::disk('public')->url($this->image);
    }
}
