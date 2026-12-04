<?php

namespace App\Models;

use App\Notifications\ResetPasswordLink;
use App\Notifications\VerifyEmailAddress;
use App\Support\LocalDay;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements FilamentUser, HasLocalePreference, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'city_id',
        'password',
        'google_id',
        'avatar_url',
        'role',
        'locale',
        'journey_stage',
        'muslim_since',
        'born_muslim',
        'gems_total',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'google_id',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'last_activity_date' => 'date',
            'last_reminded_on' => 'date',
            'reminders_enabled' => 'boolean',
            'muslim_since' => 'date',
            'born_muslim' => 'boolean',
        ];
    }

    /** Roles that work in the admin panel; everyone else is a learner. */
    public const STAFF_ROLES = ['admin', 'editor'];

    /** Emails and notifications are written in the learner's language. */
    public function preferredLocale(): string
    {
        return $this->locale ?: config('cms.default_locale');
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new VerifyEmailAddress);
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordLink($token));
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->canWriteContent();
    }

    /**
     * Google sign-ups arrive with only a name and email; the web app asks
     * them for these before letting them continue.
     */
    public function hasCompletedProfile(): bool
    {
        return filled($this->phone) && $this->city_id !== null && ($this->muslim_since !== null || $this->born_muslim);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * Admins and editors write lessons, guides and quizzes. Editors can't
     * publish or manage people and settings — an admin does that.
     */
    public function canWriteContent(): bool
    {
        return in_array($this->role, self::STAFF_ROLES, true);
    }

    /**
     * The streak as it stands now: the stored count only moves when they're
     * active, so a learner who missed a day still has the old number saved.
     */
    public function currentStreak(): int
    {
        $last = $this->last_activity_date?->toDateString();

        return $last !== null && $last >= LocalDay::today()->subDay()->toDateString()
            ? (int) $this->current_streak_days
            : 0;
    }

    /**
     * Deletes the account and everything that is theirs: progress, points,
     * badges, daily tasks, community posts, phones (cascading foreign keys),
     * plus their sessions, app tokens and notices.
     */
    public function deleteAccount(): void
    {
        DB::transaction(function () {
            $this->tokens()->delete();
            $this->notifications()->delete();
            DB::table('sessions')->where('user_id', $this->id)->delete();
            $this->delete();
        });
    }

    public function pushSubscriptions(): HasMany
    {
        return $this->hasMany(PushSubscription::class);
    }

    /** Phones with the app that get push notifications (Expo push tokens). */
    public function deviceTokens(): HasMany
    {
        return $this->hasMany(DeviceToken::class);
    }

    /** Learners who can get a push notification somewhere: a browser or the phone app. */
    public function scopeReachableByPush($query)
    {
        return $query->where(fn ($q) => $q->whereHas('pushSubscriptions')->orWhereHas('deviceTokens'));
    }

    /** The phone app's synced actions (POST /api/v1/sync). */
    public function syncEvents(): HasMany
    {
        return $this->hasMany(SyncEvent::class);
    }

    /** Which phones to notify (Laravel's notification routing for the web push channel). */
    public function routeNotificationForWebPush()
    {
        return $this->pushSubscriptions;
    }

    public function progress(): HasMany
    {
        return $this->hasMany(UserLessonProgress::class);
    }

    public function pointsLedger(): HasMany
    {
        return $this->hasMany(PointsLedgerEntry::class);
    }

    public function badges(): BelongsToMany
    {
        return $this->belongsToMany(Badge::class, 'user_badges')->withPivot('earned_at');
    }

    public function checklistLogs(): HasMany
    {
        return $this->hasMany(UserChecklistLog::class);
    }

    public function communityPosts(): HasMany
    {
        return $this->hasMany(CommunityPost::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    /** People this learner has blocked in the community. */
    public function blocks(): HasMany
    {
        return $this->hasMany(UserBlock::class);
    }

    /** Ids of people whose posts and replies this learner doesn't want to see. */
    public function blockedUserIds(): array
    {
        return $this->blocks()->pluck('blocked_user_id')->all();
    }
}
