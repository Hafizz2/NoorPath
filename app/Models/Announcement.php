<?php

namespace App\Models;

use App\Notifications\AnnouncementPosted;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Spatie\Translatable\HasTranslations;

class Announcement extends Model
{
    use HasFactory, HasTranslations;

    public array $translatable = ['title', 'body'];

    protected $fillable = [
        'created_by',
        'title',
        'image',
        'body',
        'is_published',
        'published_at',
        'push_requested',
    ];

    protected function casts(): array
    {
        return [
            'title' => 'array',
            'body' => 'array',
            'is_published' => 'boolean',
            'published_at' => 'datetime',
            'push_requested' => 'boolean',
            'pushed_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopePublished($query)
    {
        return $query->where('is_published', true);
    }

    /** Marked "send as a push notification", published (its time has come) and not sent yet. */
    public function scopePushDue($query)
    {
        return $query->published()->where('push_requested', true)->whereNull('pushed_at')
            ->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }

    /**
     * Sends it to every learner with notifications on (browser or phone app),
     * once: whoever claims pushed_at first sends it. Returns how many learners.
     */
    public function sendPush(): int
    {
        if (! static::query()->pushDue()->whereKey($this->id)->update(['pushed_at' => now()])) {
            return 0;
        }

        $sent = 0;
        User::query()->whereNotIn('role', User::STAFF_ROLES)->reachableByPush()
            ->chunkById(100, function ($users) use (&$sent) {
                Notification::send($users, new AnnouncementPosted($this));
                $sent += $users->count();
            });

        return $sent;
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

        return Storage::disk('public')->url($this->image);
    }
}
