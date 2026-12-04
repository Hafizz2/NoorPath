<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Spatie\Translatable\HasTranslations;

/**
 * An on-screen message shown once to each signed-in learner (web app and
 * phone app) until they tap OK. Who tapped it: popup_acknowledgements.
 */
class Popup extends Model
{
    use HasTranslations;

    public array $translatable = ['title', 'body', 'button_label'];

    protected $fillable = ['title', 'body', 'button_label', 'image', 'link_url', 'is_active', 'starts_at', 'ends_at', 'created_by'];

    protected function casts(): array
    {
        return [
            'title' => 'array',
            'body' => 'array',
            'button_label' => 'array',
            'is_active' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function acknowledgements(): HasMany
    {
        return $this->hasMany(PopupAcknowledgement::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Switched on and inside its dates (if it has any). */
    public function scopeLive(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()));
    }

    /** The live pop-ups this learner hasn't tapped OK on yet, oldest first. */
    public static function pendingFor(User $user, ?string $locale = null): array
    {
        $locale ??= app()->getLocale();

        return static::live()
            ->whereDoesntHave('acknowledgements', fn ($q) => $q->where('user_id', $user->id))
            ->where('created_at', '>=', $user->created_at?->copy()->subDays(30) ?? now()->subYears(10))
            ->orderBy('id')
            ->get()
            ->map(fn (Popup $p) => $p->toApi($locale))
            ->values()
            ->all();
    }

    public function toApi(string $locale): array
    {
        return [
            'id' => $this->id,
            'title' => $this->getTranslation('title', $locale),
            'body' => $this->getTranslation('body', $locale),
            'button_label' => $this->getTranslation('button_label', $locale, false) ?: null,
            'image_url' => $this->image ? Storage::disk('public')->url($this->image) : null,
            'link_url' => $this->link_url,
        ];
    }

    /** "OK" tapped (once per learner; tapping again keeps the first time). */
    public function acknowledge(User $user, string $platform = 'web', ?CarbonInterface $at = null): void
    {
        PopupAcknowledgement::firstOrCreate(
            ['popup_id' => $this->id, 'user_id' => $user->id],
            ['platform' => in_array($platform, ['web', 'app'], true) ? $platform : 'web', 'acknowledged_at' => $at ?? now()],
        );
    }
}
