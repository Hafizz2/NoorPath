<?php

namespace App\Models;

use App\Models\Concerns\DraftsForEditors;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Spatie\Translatable\HasTranslations;

class Path extends Model
{
    use DraftsForEditors, HasFactory, HasTranslations;

    public array $translatable = ['title', 'description'];

    protected $fillable = [
        'slug',
        'title',
        'description',
        'cover_image',
        'icon',
        'color',
        'order',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'title' => 'array',
            'description' => 'array',
            'is_published' => 'boolean',
        ];
    }

    public function levels(): HasMany
    {
        return $this->hasMany(Level::class)->orderBy('order');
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

    /** The published journey that follows this one. */
    public function nextPublished(): ?self
    {
        return static::query()
            ->where('is_published', true)
            ->where(fn ($q) => $q->where('order', '>', $this->order)
                ->orWhere(fn ($q) => $q->where('order', $this->order)->where('id', '>', $this->id)))
            ->orderBy('order')
            ->orderBy('id')
            ->first();
    }
}
