@extends('layouts.noor-app')

@section('title', 'Profile · Noor Path')

@php
    $navActive = 'profile';
    $user = auth()->user();
    $primaryPath = \App\Models\Path::where('is_published', true)->orderBy('order')->first();
    $primaryPathLessons = $primaryPath
        ? \App\Models\Lesson::query()
            ->join('levels', 'levels.id', '=', 'lessons.level_id')
            ->where('levels.path_id', $primaryPath->id)
            ->where('lessons.is_published', true)
            ->where('levels.is_published', true)
            ->orderBy('levels.order')->orderBy('lessons.order')
            ->select('lessons.*', 'levels.title as level_title')
            ->get()
        : collect();
    $completedIds = $user->progress()->whereNotNull('completed_at')->pluck('lesson_id')->all();
    $completedInPath = $primaryPathLessons->filter(fn ($l) => in_array($l->id, $completedIds, true))->count();
    $currentLesson = $primaryPathLessons->first(fn ($l) => ! in_array($l->id, $completedIds, true));
    $currentLevelTitle = $currentLesson ? (json_decode($currentLesson->level_title, true)['en'] ?? null) : null;
    $pathProgressPercent = $primaryPathLessons->count() > 0 ? round(($completedInPath / $primaryPathLessons->count()) * 100) : 0;
@endphp

@section('blobs')
    <div class="noor-blob" style="left: 170px; top: -120px; width: 360px; height: 360px; background: radial-gradient(circle at 40% 40%, var(--np-gold), transparent 68%); opacity: 0.4;"></div>
    <div class="noor-blob" style="left: -170px; top: 240px; width: 380px; height: 380px; background: radial-gradient(circle at 40% 40%, var(--np-emerald), transparent 68%); opacity: 0.55;"></div>
    <div class="noor-blob" style="left: 170px; top: 560px; width: 360px; height: 360px; background: radial-gradient(circle at 40% 40%, var(--np-violet), transparent 68%); opacity: 0.75;"></div>
@endsection

@section('content')
<div x-data="profilePage()" x-init="load()" style="display: flex; flex-direction: column; gap: 18px;">

    <header style="display: flex; align-items: center; justify-content: space-between;">
        <h1 class="noor-display" style="margin: 0; font-size: 30px;">Profile</h1>
        <button type="button" aria-label="Settings" class="noor-glass" style="width: 44px; height: 44px; border-radius: 16px; display: flex; align-items: center; justify-content: center; color: #fff; padding: 0; cursor: pointer;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"></path></svg>
        </button>
    </header>

    <section class="noor-glass" style="border-radius: 30px; padding: 20px; display: flex; flex-direction: column; align-items: center; gap: 10px; text-align: center;">
        <div style="width: 104px; height: 104px; border-radius: 50%; padding: 4px; box-sizing: border-box; background: conic-gradient(#34D399, #FFC857, #34D399);">
            <div style="width: 96px; height: 96px; border-radius: 50%; background: radial-gradient(circle at 35% 30%, #D1FAE5, #10B981 60%, #065F46); display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 40px; box-shadow: inset 0 0 0 3px #16122E;" class="noor-display">
                {{ mb_substr($user->name, 0, 1) }}
            </div>
        </div>
        <div style="display: flex; flex-direction: column; gap: 2px;">
            <span class="noor-display" style="font-size: 24px;">{{ $user->name }}</span>
            <span style="font-size: 14px; color: var(--np-text-muted);">{{ '@'.(Str::slug($user->name, '') ?: 'user') }}</span>
        </div>
        <span style="height: 30px; padding: 0 12px; border-radius: 999px; background: rgba(16,185,129,0.2); border: 1px solid rgba(52,211,153,0.5); color: #A7F3D0; font-size: 13px; font-weight: 700; display: flex; align-items: center; gap: 6px;">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#A7F3D0" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 14.5A8 8 0 1 1 9.5 4a6.5 6.5 0 0 0 10.5 10.5z"></path></svg>
            <span>Muslim since {{ $user->muslim_since?->format('Y') ?? now()->format('Y') }}</span>
        </span>
    </section>

    <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px;">
        <div class="noor-glass" style="border-radius: 22px; padding: 14px; display: flex; align-items: center; gap: 12px;">
            <span style="width: 40px; height: 40px; border-radius: 14px; background: rgba(255,255,255,0.1); display: flex; align-items: center; justify-content: center; flex-shrink: 0;"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#FF8A3D" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3c1 3 4 5 4 9a4 4 0 0 1-8 0c0-2 1-3 2-4 0 2 1 3 2 3 0-3-1-5 0-8z"></path></svg></span>
            <span style="display: flex; flex-direction: column;"><span class="noor-display" style="font-size: 20px; line-height: 1.1;">{{ $user->current_streak_days }} days</span><span style="font-size: 12px; color: var(--np-text-muted); font-weight: 600;">Current streak</span></span>
        </div>
        <div class="noor-glass" style="border-radius: 22px; padding: 14px; display: flex; align-items: center; gap: 12px;">
            <span style="width: 40px; height: 40px; border-radius: 14px; background: rgba(255,255,255,0.1); display: flex; align-items: center; justify-content: center; flex-shrink: 0;"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#34D399" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5L20 7"></path></svg></span>
            <span style="display: flex; flex-direction: column;"><span class="noor-display" style="font-size: 20px; line-height: 1.1;" x-text="lessonsCompleted + ' lessons'"></span><span style="font-size: 12px; color: var(--np-text-muted); font-weight: 600;">Completed</span></span>
        </div>
        <div class="noor-glass" style="border-radius: 22px; padding: 14px; display: flex; align-items: center; gap: 12px;">
            <span style="width: 40px; height: 40px; border-radius: 14px; background: rgba(255,255,255,0.1); display: flex; align-items: center; justify-content: center; flex-shrink: 0;"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#FFC857" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="9" r="6"></circle><path d="M8.5 14 7 22l5-3 5 3-1.5-8"></path></svg></span>
            <span style="display: flex; flex-direction: column;"><span class="noor-display" style="font-size: 20px; line-height: 1.1;" x-text="starsEarned + ' stars'"></span><span style="font-size: 12px; color: var(--np-text-muted); font-weight: 600;">Earned</span></span>
        </div>
        <div class="noor-glass" style="border-radius: 22px; padding: 14px; display: flex; align-items: center; gap: 12px;">
            <span style="width: 40px; height: 40px; border-radius: 14px; background: rgba(255,255,255,0.1); display: flex; align-items: center; justify-content: center; flex-shrink: 0;"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#67E8F9" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 3h12l4 6-10 12L2 9z"></path><path d="M2 9h20"></path><path d="M12 21 8 9l4-6 4 6-4 12"></path></svg></span>
            <span style="display: flex; flex-direction: column;"><span class="noor-display" style="font-size: 20px; line-height: 1.1;">{{ $user->gems_total }}</span><span style="font-size: 12px; color: var(--np-text-muted); font-weight: 600;">Gems</span></span>
        </div>
    </div>

    <div style="display: flex; align-items: baseline; justify-content: space-between;">
        <h2 class="noor-display" style="margin: 0; font-size: 20px;">Badges</h2>
        <span style="font-size: 13px; font-weight: 700; color: var(--np-gold-soft);" x-text="badgesEarned.length + ' of ' + badgesTotal"></span>
    </div>
    <div class="noor-scrollbar-none" style="display: flex; gap: 12px; overflow-x: auto; padding: 8px 4px 0;">
        <template x-for="badge in badgesEarned" :key="'earned-' + badge.id">
            <div style="width: 76px; display: flex; flex-direction: column; align-items: center; gap: 8px; flex-shrink: 0;">
                <div style="width: 64px; height: 64px; border-radius: 22px; background: radial-gradient(circle at 35% 30%, rgba(255,255,255,0.35), rgba(255,255,255,0.06) 70%); border: 1px solid rgba(255,255,255,0.35); display: flex; align-items: center; justify-content: center; transform: rotate(45deg);">
                    <span style="display: flex; transform: rotate(-45deg);" x-html="noorIcon(badge.icon || 'award', 'h-7 w-7', '#FFC857')"></span>
                </div>
                <span style="font-size: 12px; font-weight: 700; text-align: center; line-height: 1.2; color: #fff;" x-text="badge.name"></span>
            </div>
        </template>
        <template x-for="badge in badgesLocked" :key="'locked-' + badge.id">
            <div style="width: 76px; display: flex; flex-direction: column; align-items: center; gap: 8px; flex-shrink: 0;">
                <div style="width: 64px; height: 64px; border-radius: 22px; background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.15); display: flex; align-items: center; justify-content: center; transform: rotate(45deg);">
                    <span style="display: flex; transform: rotate(-45deg);"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,0.7)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"></rect><path d="M8 11V7a4 4 0 0 1 8 0v4"></path></svg></span>
                </div>
                <span style="font-size: 12px; font-weight: 700; text-align: center; line-height: 1.2; color: rgba(255,255,255,0.74);" x-text="badge.name"></span>
            </div>
        </template>
    </div>

    @if ($primaryPath)
        <a href="{{ route('paths.show', $primaryPath) }}" class="noor-glass" style="border-radius: 24px; padding: 14px; display: flex; align-items: center; gap: 14px;">
            @if ($primaryPath->cover_image_url)
                <img src="{{ $primaryPath->cover_image_url }}" alt="" style="width: 64px; height: 64px; border-radius: 16px; object-fit: cover; flex-shrink: 0;">
            @else
                <div style="width: 64px; height: 64px; border-radius: 16px; background: linear-gradient(135deg, #10B981, #7C3AED); flex-shrink: 0;"></div>
            @endif
            <span style="display: flex; flex-direction: column; gap: 8px; flex-grow: 1; min-width: 0;">
                <span style="font-weight: 800; font-size: 15px;">{{ $primaryPath->title }}</span>
                <div class="noor-progress-track" style="height: 6px;"><div class="noor-progress-fill" style="width: {{ $pathProgressPercent }}%;"></div></div>
                <span style="font-size: 12px; color: var(--np-text-muted);">Level {{ $completedInPath + 1 }} of {{ $primaryPathLessons->count() }}{{ $currentLevelTitle ? ' · '.$currentLevelTitle : '' }}</span>
            </span>
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,0.74)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 6 6 6-6 6"></path></svg>
        </a>
    @endif

    <section class="noor-glass" style="border-radius: 24px; padding: 6px; display: flex; flex-direction: column;">
        <div style="display: flex; align-items: center; gap: 12px; min-height: 56px; padding: 0 12px;">
            <span style="width: 36px; height: 36px; border-radius: 12px; background: rgba(255,255,255,0.1); display: flex; align-items: center; justify-content: center; flex-shrink: 0;"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"></circle><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"></path></svg></span>
            <span style="flex-grow: 1; font-size: 15px; font-weight: 700;">Prayer reminders</span>
            <span style="font-size: 13px; color: var(--np-text-muted); font-weight: 600;">Coming soon</span>
        </div>
        <div style="display: flex; align-items: center; gap: 12px; min-height: 56px; padding: 0 12px; border-radius: 18px;">
            <span style="width: 36px; height: 36px; border-radius: 12px; background: rgba(255,255,255,0.1); display: flex; align-items: center; justify-content: center; flex-shrink: 0;"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="8" r="3.5"></circle><path d="M2.5 20a6.5 6.5 0 0 1 13 0"></path><path d="M16 4.5a3.5 3.5 0 0 1 0 7"></path><path d="M18 14a6 6 0 0 1 3.5 6"></path></svg></span>
            <span style="flex-grow: 1; font-size: 15px; font-weight: 700;">My mentor</span>
            <span style="font-size: 13px; color: var(--np-text-muted); font-weight: 600;">Coming soon</span>
        </div>
        <div style="display: flex; align-items: center; gap: 12px; min-height: 56px; padding: 0 12px; border-radius: 18px;">
            <span style="width: 36px; height: 36px; border-radius: 12px; background: rgba(255,255,255,0.1); display: flex; align-items: center; justify-content: center; flex-shrink: 0;"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M3 12h18"></path><path d="M12 3a14 14 0 0 1 0 18a14 14 0 0 1 0-18z"></path></svg></span>
            <span style="flex-grow: 1; font-size: 15px; font-weight: 700;">Language</span>
            <span style="font-size: 13px; color: var(--np-text-muted); font-weight: 600;">English</span>
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,0.74)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 6 6 6-6 6"></path></svg>
        </div>
        <button type="button" @click="supportOpen = true" style="display: flex; align-items: center; gap: 12px; min-height: 56px; padding: 0 12px; border-radius: 18px; background: transparent; border: none; color: #fff; text-align: left; cursor: pointer; width: 100%;">
            <span style="width: 36px; height: 36px; border-radius: 12px; background: rgba(255,255,255,0.1); display: flex; align-items: center; justify-content: center; flex-shrink: 0;"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M9.5 9.5a2.5 2.5 0 0 1 4.8 1c0 1.7-2.3 2-2.3 3.5"></path><path d="M12 17.5v.01"></path></svg></span>
            <span style="flex-grow: 1; font-size: 15px; font-weight: 700;">Help &amp; support</span>
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,0.74)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 6 6 6-6 6"></path></svg>
        </button>
        <form method="POST" action="{{ route('logout') }}" style="padding: 6px 12px 0;">
            @csrf
            <button type="submit" style="width: 100%; height: 48px; border-radius: 16px; border: none; background: rgba(255,107,139,0.12); color: #FF6B8B; font-weight: 700; font-size: 14px; cursor: pointer;">Log out</button>
        </form>
    </section>

    <template x-if="supportOpen">
        <div x-cloak style="position: fixed; inset: 0; z-index: 50;">
            <div @click="supportOpen = false" style="position: absolute; inset: 0; background: rgba(8,5,20,0.6); backdrop-filter: blur(4px);"></div>
            <div style="position: absolute; left: 0; right: 0; bottom: 0; max-width: 480px; margin: 0 auto; min-height: 50vh; max-height: 88vh; overflow-y: auto; box-sizing: border-box; padding: 22px 20px calc(40px + env(safe-area-inset-bottom, 0px)); border-radius: 32px 32px 0 0; background: rgba(34,28,66,0.96); backdrop-filter: blur(24px); border-top: 1px solid rgba(255,255,255,0.25); display: flex; flex-direction: column; gap: 16px;">
                <div style="width: 44px; height: 5px; border-radius: 999px; background: rgba(255,255,255,0.3); align-self: center; flex-shrink: 0;"></div>
                <div style="display: flex; align-items: center; justify-content: space-between; flex-shrink: 0;">
                    <h2 class="noor-display" style="margin: 0; font-size: 20px;">Help &amp; support</h2>
                    <button type="button" @click="supportOpen = false" aria-label="Close" style="width: 40px; height: 40px; border-radius: 14px; border: none; background: rgba(255,255,255,0.1); color: #fff; display: flex; align-items: center; justify-content: center; cursor: pointer; flex-shrink: 0;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 6l12 12"></path><path d="M18 6 6 18"></path></svg>
                    </button>
                </div>
                <p style="margin: 0; font-size: 14px; color: var(--np-text-muted); line-height: 1.5; flex-shrink: 0;">Reach out any time — we're happy to help.</p>
                <a href="https://t.me/hafiz_j3" target="_blank" rel="noopener" class="noor-glass" style="display: flex; align-items: center; gap: 14px; padding: 14px; border-radius: 18px; flex-shrink: 0;">
                    <span style="width: 40px; height: 40px; border-radius: 14px; background: rgba(103,232,249,0.15); display: flex; align-items: center; justify-content: center; flex-shrink: 0;"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#67E8F9" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 2 11 13"></path><path d="M22 2 15 22l-4-9-9-4 20-7z"></path></svg></span>
                    <span style="display: flex; flex-direction: column;">
                        <span style="font-weight: 700; font-size: 15px;">Telegram</span>
                        <span style="font-size: 13px; color: var(--np-text-muted);">@hafiz_j3</span>
                    </span>
                </a>
                <a href="tel:0932018486" class="noor-glass" style="display: flex; align-items: center; gap: 14px; padding: 14px; border-radius: 18px; flex-shrink: 0;">
                    <span style="width: 40px; height: 40px; border-radius: 14px; background: rgba(52,211,153,0.15); display: flex; align-items: center; justify-content: center; flex-shrink: 0;"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#34D399" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"></path></svg></span>
                    <span style="display: flex; flex-direction: column;">
                        <span style="font-weight: 700; font-size: 15px;">Call us</span>
                        <span style="font-size: 13px; color: var(--np-text-muted);">0932018486</span>
                    </span>
                </a>
            </div>
        </div>
    </template>
</div>
@endsection

@section('scripts')
<script>
    function profilePage() {
        return {
            lessonsCompleted: 0,
            starsEarned: 0,
            badgesEarned: [],
            badgesLocked: [],
            badgesTotal: 0,
            supportOpen: false,
            async load() {
                const [summary, badges] = await Promise.all([
                    apiFetch('/api/v1/me/progress'),
                    apiFetch('/api/v1/me/badges'),
                ]);
                this.lessonsCompleted = summary.lessons_completed;
                this.starsEarned = summary.stars_earned;
                this.badgesTotal = summary.badges_total;
                this.badgesEarned = badges.earned;
                this.badgesLocked = badges.locked;
            },
        };
    }
</script>
@endsection
