<?php

namespace App\Models;

use App\Models\Concerns\DraftsForEditors;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;
use Spatie\Translatable\HasTranslations;

class Lesson extends Model
{
    use DraftsForEditors, HasFactory, HasTranslations;

    public array $translatable = ['title', 'summary', 'content'];

    protected $fillable = [
        'level_id',
        'slug',
        'title',
        'summary',
        'cover_image',
        'content',
        'status',
        'node_type',
        'points',
        'order',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'title' => 'array',
            'summary' => 'array',
            'content' => 'array',
            'is_published' => 'boolean',
        ];
    }

    public function level(): BelongsTo
    {
        return $this->belongsTo(Level::class);
    }

    public function quiz(): HasOne
    {
        return $this->hasOne(Quiz::class);
    }

    /** The questions of this lesson's quiz (edited on the lesson's "Quiz questions" tab). */
    public function questions(): HasManyThrough
    {
        return $this->hasManyThrough(Question::class, Quiz::class)->orderBy('questions.order');
    }

    public function progress(): HasMany
    {
        return $this->hasMany(UserLessonProgress::class);
    }

    /** The first published lesson the learner hasn't finished, in journey order. */
    public static function nextFor(int $userId): ?self
    {
        return static::query()
            ->where('lessons.is_published', true)
            ->whereDoesntHave('progress', fn ($q) => $q->where('user_id', $userId)->whereNotNull('completed_at'))
            ->whereHas('level', fn ($q) => $q->where('is_published', true)->whereHas('path', fn ($q) => $q->where('is_published', true)))
            ->with(['level.path'])
            ->join('levels', 'levels.id', '=', 'lessons.level_id')
            ->join('paths', 'paths.id', '=', 'levels.path_id')
            ->orderBy('paths.order')
            ->orderBy('levels.order')
            ->orderBy('lessons.order')
            ->select('lessons.*')
            ->first();
    }

    protected static function booted(): void
    {
        static::created(function (Lesson $lesson) {
            $lesson->quiz()->create(['pass_percent' => 60]);
        });
    }

    public function getCoverImageUrlAttribute(): ?string
    {
        if (! $this->cover_image) {
            return null;
        }

        if (str_starts_with($this->cover_image, 'http') || str_starts_with($this->cover_image, 'images/')) {
            return str_starts_with($this->cover_image, 'http') ? $this->cover_image : asset($this->cover_image);
        }

        return Storage::disk('public')->url($this->cover_image);
    }

    /**
     * Resolve a relative media path stored in a content block into a full URL,
     * leaving already-absolute URLs (e.g. pasted YouTube links) untouched.
     */
    public function resolveMediaUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        if (str_starts_with($path, 'http')) {
            return $path;
        }

        if (str_starts_with($path, 'images/')) {
            return asset($path);
        }

        return Storage::disk('public')->url($path);
    }
}
