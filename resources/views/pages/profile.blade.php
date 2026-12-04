@extends('layouts.noor-app')

@section('title', __('Profile').' · Rihla')

@php
    $navActive = 'profile';
    $user = auth()->user();
    // The course they are actually on: where they last made progress, else the first one.
    $lastPathId = $user->progress()->latest('updated_at')->with('lesson.level')->first()?->lesson?->level?->path_id;
    $primaryPath = ($lastPathId ? \App\Models\Path::where('is_published', true)->find($lastPathId) : null)
        ?? \App\Models\Path::where('is_published', true)->orderBy('order')->first();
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
    $currentLevelTitle = $currentLesson ? (\App\Models\Level::find($currentLesson->level_id)?->getTranslation('title', app()->getLocale())) : null;
    $pathProgressPercent = $primaryPathLessons->count() > 0 ? round(($completedInPath / $primaryPathLessons->count()) * 100) : 0;
@endphp

@section('content')
<div x-data="profilePage()" x-init="load()" style="display: flex; flex-direction: column; gap: 18px;">

    <section class="noor-hero-panel" style="align-items: center; text-align: center; gap: 12px; position: relative; overflow: hidden; isolation: isolate;">
        {{-- The Rihla "R" as a large, faint watermark behind the header. --}}
        <img src="{{ asset('images/brand/rihla-r.webp') }}" alt="" aria-hidden="true" width="210" height="266" style="position: absolute; right: -46px; bottom: 26px; width: 210px; height: auto; opacity: 0.07; transform: rotate(-8deg); z-index: -1; pointer-events: none;">
        <header style="align-self: stretch; display: flex; align-items: center; justify-content: space-between;">
            <h1 style="margin: 0;"><span class="noor-sr-only">{{ __('Profile') }}</span>@include('partials.rihla-logo', ['wordmark' => true, 'onHero' => true, 'size' => 37])</h1>
            <a href="{{ route('about') }}" class="noor-hero-btn" aria-label="{{ __('About us') }}"><x-app-icon name="info" :size="20" /></a>
        </header>
        <div style="width: 92px; height: 92px; border-radius: 50%; padding: 3px; box-sizing: border-box; border: 2px solid var(--np-hero-accent);">
            <div class="noor-display" style="width: 100%; height: 100%; border-radius: 50%; background: var(--np-hero-accent); color: #061B1C; display: flex; align-items: center; justify-content: center; font-size: 38px;">
                {{ mb_substr($user->name, 0, 1) }}
            </div>
        </div>
        <div style="display: flex; flex-direction: column; gap: 2px;">
            <span class="noor-display" style="font-size: 26px;">{{ $user->name }}</span>
            @if ($user->city)
                <span style="font-size: 14px; color: var(--np-on-hero-muted); display: flex; align-items: center; justify-content: center; gap: 4px;"><x-app-icon name="map-pin" :size="14" />{{ $user->city->getTranslation('name', app()->getLocale()) }}</span>
            @endif
        </div>
        @if ($user->muslim_since)
            <a href="{{ route('profile.edit') }}" style="min-height: 34px; padding: 4px 6px 4px 12px; box-sizing: border-box; border-radius: 999px; border: 1px solid var(--np-hero-accent); color: var(--np-hero-accent); font-size: 13px; font-weight: 700; display: flex; align-items: center; gap: 6px;" aria-label="{{ __('Edit my details') }}">
                <x-app-icon name="moon" :size="14" />
                <span>{{ __('Muslim since :date', ['date' => \App\Support\ProfileFields::longDate($user->muslim_since)]) }}</span>
                <span style="width: 24px; height: 24px; border-radius: 50%; background: var(--np-hero-fill); display: flex; align-items: center; justify-content: center;"><x-app-icon name="pencil" :size="12" /></span>
            </a>
            <span style="font-size: 13px; color: var(--np-on-hero-muted);">{{ __(':time in Islam', ['time' => \App\Support\ProfileFields::timeInIslam($user->muslim_since)]) }}</span>
        @elseif ($user->born_muslim)
            <a href="{{ route('profile.edit') }}" style="min-height: 34px; padding: 4px 12px; box-sizing: border-box; border-radius: 999px; border: 1px solid var(--np-hero-accent); color: var(--np-hero-accent); font-size: 13px; font-weight: 700; display: flex; align-items: center; gap: 6px;" aria-label="{{ __('Edit my details') }}">
                <x-app-icon name="moon" :size="14" /><span>{{ __('Muslim since birth') }}</span>
            </a>
        @endif
    </section>

    @if (session('status'))
        <div class="noor-card" role="status" style="position: relative; border-radius: 12px; padding: 10px 14px; font-size: 14px; font-weight: 700; color: var(--np-success); display: flex; align-items: center; gap: 8px;"><x-app-icon name="check-circle" :size="18" />{{ session('status') }}</div>
    @endif

    {{-- position + z-index: drawn above the header it tucks into (the header is positioned for its watermark). --}}
    <section class="noor-card" style="position: relative; z-index: 1; border-radius: 16px; padding: 14px 4px; display: grid; grid-template-columns: repeat(4, minmax(0, 1fr));">
        @foreach ([
            ['value' => $user->currentStreak(), 'label' => __('Current streak'), 'js' => null],
            ['value' => null, 'label' => __('Completed'), 'js' => "loading ? '…' : lessonsCompleted"],
            ['value' => null, 'label' => __('Stars'), 'js' => "loading ? '…' : starsEarned"],
            ['value' => $user->gems_total, 'label' => __('Gems'), 'js' => null],
        ] as $i => $stat)
            <div style="display: flex; flex-direction: column; align-items: center; gap: 2px; text-align: center; padding: 0 4px; {{ $i ? 'border-left: 1px solid var(--np-border);' : '' }}">
                @if ($stat['js'])
                    <span class="noor-display" style="font-size: 22px; line-height: 1.2;" x-text="{{ $stat['js'] }}"></span>
                @else
                    <span class="noor-display" style="font-size: 22px; line-height: 1.2;">{{ $stat['value'] }}</span>
                @endif
                <span style="font-size: 12.5px; color: var(--np-text-muted); font-weight: 600; line-height: 1.25;">{{ $stat['label'] }}</span>
            </div>
        @endforeach
    </section>

    <div style="display: flex; align-items: baseline; justify-content: space-between;">
        <h2 class="noor-display" style="margin: 0; font-size: 20px;">{{ __('Badges') }}</h2>
        <span style="font-size: 13px; font-weight: 700; color: var(--np-primary-text);" x-text="t(':current of :total', { current: badgesEarned.length, total: badgesTotal })"></span>
    </div>
    <div class="noor-scrollbar-none" style="display: flex; gap: 12px; overflow-x: auto; padding: 8px 4px 0;">
        <template x-if="loading">
            <div style="display: flex; gap: 12px;">
                <template x-for="i in 4" :key="i"><div class="noor-skeleton" style="width: 60px; height: 60px; border-radius: 50%; flex-shrink: 0; margin: 0 8px;"></div></template>
            </div>
        </template>
        <template x-for="badge in badgesEarned" :key="'earned-' + badge.id">
            <div style="width: 76px; display: flex; flex-direction: column; align-items: center; gap: 8px; flex-shrink: 0;">
                <div style="width: 60px; height: 60px; border-radius: 50%; background: var(--np-accent-soft); color: var(--np-accent-text); display: flex; align-items: center; justify-content: center;">
                    <span style="display: flex;" x-html="noorIcon(badge.icon || 'award', 26)"></span>
                </div>
                <span style="font-size: 12px; font-weight: 700; text-align: center; line-height: 1.2; color: var(--np-text);" x-text="badge.name"></span>
            </div>
        </template>
        <template x-for="badge in badgesLocked" :key="'locked-' + badge.id">
            <div style="width: 76px; display: flex; flex-direction: column; align-items: center; gap: 8px; flex-shrink: 0;">
                <div style="width: 60px; height: 60px; border-radius: 50%; background: var(--np-surface-2); border: 1px dashed var(--np-border-strong); color: var(--np-text-faint); display: flex; align-items: center; justify-content: center;">
                    <x-app-icon name="lock" :size="22" />
                </div>
                <span style="font-size: 12px; font-weight: 700; text-align: center; line-height: 1.2; color: var(--np-text-muted);" x-text="badge.name"></span>
            </div>
        </template>
    </div>

    @if ($primaryPath)
        <a href="{{ route('paths.show', $primaryPath) }}" class="noor-card" style="border-radius: 16px; padding: 14px; display: flex; align-items: center; gap: 14px;">
            @if ($primaryPath->cover_image_url)
                <img loading="lazy" decoding="async" src="{{ $primaryPath->cover_image_url }}" alt="" style="width: 64px; height: 64px; border-radius: 16px; object-fit: cover; flex-shrink: 0;">
            @else
                <div style="width: 64px; height: 64px; border-radius: 16px; background: var(--np-placeholder); flex-shrink: 0;"></div>
            @endif
            <span style="display: flex; flex-direction: column; gap: 8px; flex-grow: 1; min-width: 0;">
                <span style="font-weight: 800; font-size: 15px;">{{ $primaryPath->title }}</span>
                <div class="noor-progress-track" style="height: 6px;"><div class="noor-progress-fill" style="width: {{ $pathProgressPercent }}%;"></div></div>
                <span style="font-size: 12px; color: var(--np-text-muted);">{{ __('Level :number of :total', ['number' => $completedInPath + 1, 'total' => $primaryPathLessons->count()]) }}{{ $currentLevelTitle ? ' · '.$currentLevelTitle : '' }}</span>
            </span>
            <x-app-icon name="chevron-right" :size="20" style="color: var(--np-text-muted)" />
        </a>
    @endif

    <section class="noor-card" style="border-radius: 16px; padding: 6px; display: flex; flex-direction: column;">
        <a href="{{ route('profile.edit') }}" style="display: flex; align-items: center; gap: 12px; min-height: 56px; padding: 0 12px; border-radius: 16px;">
            <span style="width: 36px; height: 36px; border-radius: 12px; background: var(--np-surface-2); display: flex; align-items: center; justify-content: center; flex-shrink: 0;"><x-app-icon name="pencil" :size="18" /></span>
            <span style="flex-grow: 1; font-size: 15px; font-weight: 700;">{{ __('Edit my details') }}</span>
            <x-app-icon name="chevron-right" :size="18" style="color: var(--np-text-muted)" />
        </a>
        @if (\App\Models\Setting::mentorsEnabled())
        <a href="{{ route('mentors') }}" style="display: flex; align-items: center; gap: 12px; min-height: 56px; padding: 0 12px; border-radius: 16px;">
            <span style="width: 36px; height: 36px; border-radius: 12px; background: var(--np-surface-2); display: flex; align-items: center; justify-content: center; flex-shrink: 0;"><x-app-icon name="users" :size="18" /></span>
            <span style="flex-grow: 1; font-size: 15px; font-weight: 700;">{{ __('Find a mentor') }}</span>
            <x-app-icon name="chevron-right" :size="18" style="color: var(--np-text-muted)" />
        </a>
        @endif
        <form method="POST" action="{{ route('locale.update') }}" style="margin: 0; display: flex; align-items: center; gap: 12px; min-height: 56px; padding: 0 12px; border-radius: 16px;">
            @csrf
            <span style="width: 36px; height: 36px; border-radius: 12px; background: var(--np-surface-2); display: flex; align-items: center; justify-content: center; flex-shrink: 0;"><x-app-icon name="globe" :size="18" /></span>
            <span style="flex-grow: 1; font-size: 15px; font-weight: 700;">{{ __('Language') }}</span>
            @include('partials.noor-picker', [
                'title' => __('Language'),
                'name' => 'locale',
                'options' => \App\Support\Languages::all(),
                'value' => app()->getLocale(),
                'submit' => true,
                'compact' => true,
            ])
        </form>
        <div x-data="{ theme: noorTheme.get() }" style="display: flex; flex-direction: column; gap: 10px; padding: 10px 12px;">
            <div style="display: flex; align-items: center; gap: 12px;">
                <span style="width: 36px; height: 36px; border-radius: 12px; background: var(--np-surface-2); display: flex; align-items: center; justify-content: center; flex-shrink: 0;"><x-app-icon name="moon" :size="18" /></span>
                <span style="flex-grow: 1; font-size: 15px; font-weight: 700;">{{ __('Appearance') }}</span>
            </div>
            <div class="noor-segmented" role="group" aria-label="{{ __('Appearance') }}">
                @foreach (['light' => __('Light'), 'dark' => __('Dark'), 'system' => __('Automatic')] as $value => $label)
                    <button type="button" @click="theme = '{{ $value }}'; noorTheme.set(theme)" :aria-pressed="theme === '{{ $value }}'">{{ $label }}</button>
                @endforeach
            </div>
        </div>
        {{-- Daily reminder on the phone (Web Push). --}}
        <div x-data="noorReminders()" x-init="init()" style="display: flex; flex-direction: column; gap: 10px; padding: 10px 12px;">
            <div style="display: flex; align-items: center; gap: 12px;">
                <span style="width: 36px; height: 36px; border-radius: 12px; background: var(--np-surface-2); display: flex; align-items: center; justify-content: center; flex-shrink: 0;"><x-app-icon name="bell" :size="18" /></span>
                <span style="flex-grow: 1; display: flex; flex-direction: column; gap: 2px;">
                    <span style="font-size: 15px; font-weight: 700;">{{ __('Daily reminder') }}</span>
                    <span style="font-size: 12.5px; color: var(--np-text-muted);">{{ __('A nudge to learn and keep your streak — only on days you haven\'t yet.') }}</span>
                </span>
                <button type="button" class="noor-switch" role="switch" :aria-checked="on" :disabled="busy || !available" @click="toggle()" aria-label="{{ __('Daily reminder') }}"><span></span></button>
            </div>
            <div x-show="on" x-cloak style="display: flex; align-items: center; gap: 12px; padding-left: 48px;">
                <span style="flex-grow: 1; font-size: 14px; color: var(--np-text-muted);">{{ __('Remind me at') }}</span>
                @include('partials.noor-picker', [
                    'title' => __('Remind me at'),
                    'options' => \App\Support\ReminderHours::options(),
                    'value' => auth()->user()->reminder_hour,
                    'model' => 'hour',
                    'compact' => true,
                ])
            </div>
            <p x-show="message" x-cloak role="status" style="margin: 0; padding-left: 48px; font-size: 13px; line-height: 1.45; color: var(--np-text-muted);" x-text="message"></p>
        </div>
        <button type="button" @click="supportOpen = true" style="display: flex; align-items: center; gap: 12px; min-height: 56px; padding: 0 12px; border-radius: 16px; background: transparent; border: none; color: var(--np-text); text-align: left; cursor: pointer; width: 100%;">
            <span style="width: 36px; height: 36px; border-radius: 12px; background: var(--np-surface-2); display: flex; align-items: center; justify-content: center; flex-shrink: 0;"><x-app-icon name="help-circle" :size="18" /></span>
            <span style="flex-grow: 1; font-size: 15px; font-weight: 700;">{{ __('Help & support') }}</span>
            <x-app-icon name="chevron-right" :size="18" style="color: var(--np-text-muted)" />
        </button>
        {{-- Easy to find on purpose (app stores require it). Team accounts see why they can't here. --}}
        <a href="{{ route('account.delete') }}" style="display: flex; align-items: center; gap: 12px; min-height: 56px; padding: 0 12px; border-radius: 16px; color: var(--np-danger);">
            <span style="width: 36px; height: 36px; border-radius: 12px; background: var(--np-danger-soft); display: flex; align-items: center; justify-content: center; flex-shrink: 0;"><x-app-icon name="trash" :size="18" /></span>
            <span style="flex-grow: 1; font-size: 15px; font-weight: 700;">{{ __('Delete my account') }}</span>
            <x-app-icon name="chevron-right" :size="18" style="color: var(--np-text-muted)" />
        </a>
        <form method="POST" action="{{ route('logout') }}" style="padding: 6px 12px 0;">
            @csrf
            <button type="submit" style="width: 100%; height: 48px; border-radius: 16px; border: none; background: var(--np-heart-soft); color: var(--np-heart); font-weight: 700; font-size: 14px; cursor: pointer;">{{ __('Log out') }}</button>
        </form>
    </section>

    {{-- Signature: the app icon and name. --}}
    <footer style="display: flex; flex-direction: column; align-items: center; gap: 8px; padding-top: 4px;">
        @include('partials.rihla-logo', ['size' => 40])
        <span style="font-size: 12px; color: var(--np-text-faint);">Rihla · رحلة · ሪሕላ</span>
    </footer>

    <template x-if="supportOpen">
        <div x-cloak style="position: fixed; inset: 0; z-index: 50;">
            <div @click="supportOpen = false" style="position: absolute; inset: 0; background: var(--np-scrim);"></div>
            <div style="position: absolute; left: 0; right: 0; bottom: 0; max-width: 480px; margin: 0 auto; min-height: 50vh; max-height: 88vh; overflow-y: auto; box-sizing: border-box; padding: 22px 20px calc(40px + env(safe-area-inset-bottom, 0px)); border-radius: 16px 32px 0 0; background: var(--np-surface); border-top: 1px solid var(--np-border); display: flex; flex-direction: column; gap: 16px;">
                <div style="width: 44px; height: 5px; border-radius: 999px; background: var(--np-surface-2); align-self: center; flex-shrink: 0;"></div>
                <div style="display: flex; align-items: center; justify-content: space-between; flex-shrink: 0;">
                    <h2 class="noor-display" style="margin: 0; font-size: 20px;">{{ __('Help & support') }}</h2>
                    <button type="button" @click="supportOpen = false" aria-label="{{ __('Close') }}" style="width: 40px; height: 40px; border-radius: 12px; border: none; background: var(--np-surface-2); color: var(--np-text); display: flex; align-items: center; justify-content: center; cursor: pointer; flex-shrink: 0;">
                        <x-app-icon name="x" :size="18" />
                    </button>
                </div>
                <p style="margin: 0; font-size: 14px; color: var(--np-text-muted); line-height: 1.5; flex-shrink: 0;">{{ __('Reach out any time — we\'re happy to help.') }}</p>
                @php $support = \App\Models\Setting::support(); @endphp
                @if ($support['telegram_url'])
                <a href="{{ $support['telegram_url'] }}" target="_blank" rel="noopener" class="noor-card" style="display: flex; align-items: center; gap: 14px; padding: 14px; border-radius: 16px; flex-shrink: 0;">
                    <span style="width: 40px; height: 40px; border-radius: 12px; background: var(--np-surface-2); display: flex; align-items: center; justify-content: center; flex-shrink: 0;"><x-app-icon name="send" :size="20" style="color: var(--np-gem)" /></span>
                    <span style="display: flex; flex-direction: column;">
                        <span style="font-weight: 700; font-size: 15px;">{{ __('Telegram') }}</span>
                        <span style="font-size: 13px; color: var(--np-text-muted);">{{ '@'.$support['telegram'] }}</span>
                    </span>
                </a>
                @endif
                @if ($support['phone_url'])
                <a href="{{ $support['phone_url'] }}" class="noor-card" style="display: flex; align-items: center; gap: 14px; padding: 14px; border-radius: 16px; flex-shrink: 0;">
                    <span style="width: 40px; height: 40px; border-radius: 12px; background: var(--np-primary-soft); display: flex; align-items: center; justify-content: center; flex-shrink: 0;"><x-app-icon name="phone" :size="20" style="color: var(--np-primary-text)" /></span>
                    <span style="display: flex; flex-direction: column;">
                        <span style="font-weight: 700; font-size: 15px;">{{ __('Call us') }}</span>
                        <span style="font-size: 13px; color: var(--np-text-muted);">{{ $support['phone'] }}</span>
                    </span>
                </a>
                @endif
            </div>
        </div>
    </template>
</div>
@endsection

@section('scripts')
<script>
    /** The "Daily reminder" switch: phone permission + subscription, and the reminder hour. */
    function noorReminders() {
        return {
            on: false,
            available: noorPush.supported(),
            busy: false,
            hour: '{{ auth()->user()->reminder_hour }}',
            message: '',
            async init() {
                if (!this.available) {
                    this.message = noorPush.needsInstall()
                        ? t('On iPhone, first add Rihla to your Home Screen (Share → Add to Home Screen), then turn this on from there.')
                        : t('This phone or browser can\'t show notifications.');
                    return;
                }
                try {
                    const settings = await apiFetch('/api/v1/me/reminders');
                    this.on = settings.enabled && !!(await noorPush.current());
                } catch (e) { /* offline: leave it off */ }
                this.$watch('hour', () => this.on && this.save(true));
            },
            async toggle() {
                this.busy = true;
                this.message = '';
                try {
                    if (this.on) {
                        await noorPush.disable();
                        await this.save(false);
                        this.on = false;
                    } else if (await noorPush.enable()) {
                        await this.save(true);
                        this.on = true;
                        this.message = t('Reminders are on.');
                    } else {
                        this.message = ('Notification' in window && Notification.permission === 'denied')
                            ? t('Notifications are blocked for Rihla. Allow them in your phone\'s settings, then try again.')
                            : t('Notifications could not be turned on. Please try again.');
                    }
                } catch (e) {
                    this.message = noorErrorMessage(e);
                } finally {
                    this.busy = false;
                }
            },
            save(enabled) {
                return apiFetch('/api/v1/me/reminders', { method: 'POST', body: JSON.stringify({ enabled, hour: Number(this.hour) }) });
            },
        };
    }

    function profilePage() {
        return {
            lessonsCompleted: 0,
            starsEarned: 0,
            badgesEarned: [],
            badgesLocked: [],
            badgesTotal: 0,
            supportOpen: false,
            loading: true,
            async load() {
                try {
                    const [summary, badges] = await Promise.all([
                        apiFetch('/api/v1/me/progress'),
                        apiFetch('/api/v1/me/badges'),
                    ]);
                    this.lessonsCompleted = summary.lessons_completed;
                    this.starsEarned = summary.stars_earned;
                    this.badgesTotal = summary.badges_total;
                    this.badgesEarned = badges.earned;
                    this.badgesLocked = badges.locked;
                } catch (e) {
                    /* numbers stay at 0; the top bar already showed activity */
                } finally {
                    this.loading = false;
                }
            },
        };
    }
</script>
@endsection
