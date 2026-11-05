<?php

namespace App\Models;

use App\Models\Concerns\DraftsForEditors;
use App\Support\ArticleContent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

/**
 * A standalone how-to article (e.g. "How to pray"), outside the journey.
 * Uses the same block content as lessons.
 */
class Guide extends Model
{
    use DraftsForEditors, HasTranslations;

    public array $translatable = ['title', 'summary', 'content'];

    protected $fillable = [
        'slug',
        'category',
        'title',
        'summary',
        'content',
        'cover_image',
        'order',
        'is_featured',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'is_featured' => 'boolean',
            'is_published' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function getCoverImageUrlAttribute(): ?string
    {
        return ArticleContent::mediaUrl($this->cover_image);
    }

    /** @return array<string, string> key => label in the current language */
    public static function categories(): array
    {
        return array_map(fn (string $label) => __($label), config('cms.guide_categories'));
    }

    /** Number of "step" blocks, shown as "7 steps" on the guide card. */
    public function stepCount(?string $locale = null): int
    {
        return collect(ArticleContent::normalize($this->getTranslation('content', $locale ?? app()->getLocale())))
            ->where('type', 'step')
            ->count();
    }
}
