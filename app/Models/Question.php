<?php

namespace App\Models;

use App\Support\ArticleContent;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Translatable\HasTranslations;

/**
 * A quiz question. What "options" holds depends on the type:
 *
 *  - choice / image_choice: the answers (for pictures: their optional labels,
 *    with the pictures in option_images); correct_index is the right one
 *  - true_false: nothing — the app shows True / False; correct_index 0 = true
 *  - order: the items in the right order (learners get them shuffled)
 *  - match: [left, right] pairs (learners get the right side shuffled)
 *
 * Any question can have an audio recording to listen to first.
 */
class Question extends Model
{
    use HasFactory, HasTranslations;

    public const TYPES = [
        'choice' => 'Multiple choice',
        'true_false' => 'True or false',
        'image_choice' => 'Pick the picture',
        'order' => 'Put in order',
        'match' => 'Match pairs',
    ];

    public array $translatable = ['question', 'options', 'explanation'];

    protected $fillable = [
        'quiz_id',
        'type',
        'question',
        'options',
        'option_images',
        'image',
        'audio',
        'note_text',
        'note_citation',
        'correct_index',
        'explanation',
        'points',
        'order',
    ];

    protected $attributes = [
        'type' => 'choice',
    ];

    protected function casts(): array
    {
        return [
            'question' => 'array',
            'options' => 'array',
            'option_images' => 'array',
            'explanation' => 'array',
        ];
    }

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    /** Ordering and matching are answered with a list of positions; the rest with one. */
    public function answersWithList(): bool
    {
        return in_array($this->type, ['order', 'match'], true);
    }

    /**
     * $answer is the chosen index — or, for order/match, the original
     * positions in the order the learner put them (all correct = 0, 1, 2 …).
     */
    public function isCorrect(mixed $answer): bool
    {
        if ($this->answersWithList()) {
            $count = count((array) $this->getTranslation('options', app()->getLocale()));

            return is_array($answer)
                && $count > 0
                && array_map('intval', array_values($answer)) === range(0, $count - 1);
        }

        return is_numeric($answer) && (int) $answer === (int) $this->correct_index;
    }

    public function getImageUrlAttribute(): ?string
    {
        return ArticleContent::mediaUrl($this->image);
    }

    public function getAudioUrlAttribute(): ?string
    {
        return ArticleContent::mediaUrl($this->audio);
    }

    /** @return list<string> */
    public function getOptionImageUrlsAttribute(): array
    {
        return array_map(fn ($path) => ArticleContent::mediaUrl($path), array_values($this->option_images ?? []));
    }
}
