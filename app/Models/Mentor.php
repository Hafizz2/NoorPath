<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A volunteer new Muslims can call, found by city on the Mentors page. */
class Mentor extends Model
{
    protected $fillable = [
        'name',
        'phone',
        'telegram',
        'city_id',
        'address',
        'is_active',
        'order',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /** Stored as the bare username, however it was pasted: "@name", "t.me/name" or a full link. */
    public function setTelegramAttribute(?string $value): void
    {
        $value = trim((string) $value);
        $value = preg_replace('~^(https?://)?(www\.)?(t\.me|telegram\.me)/~i', '', $value);
        $this->attributes['telegram'] = ltrim($value, '@') ?: null;
    }

    public function getTelegramUrlAttribute(): ?string
    {
        return $this->telegram ? 'https://t.me/'.$this->telegram : null;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    /** Cities that have at least one active mentor, as [{id, name}] in list order. */
    public static function cities(): array
    {
        return City::whereHas('mentors', fn ($q) => $q->where('is_active', true))
            ->orderBy('order')
            ->get()
            ->map(fn (City $city) => ['id' => $city->id, 'name' => $city->name])
            ->all();
    }
}
