<?php

namespace App\Models;

use App\Models\Concerns\DraftsForEditors;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

class Level extends Model
{
    use DraftsForEditors, HasFactory, HasTranslations;

    public array $translatable = ['title'];

    protected $fillable = [
        'path_id',
        'slug',
        'title',
        'order',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'title' => 'array',
            'is_published' => 'boolean',
        ];
    }

    public function path(): BelongsTo
    {
        return $this->belongsTo(Path::class);
    }

    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class)->orderBy('order');
    }
}
