@extends('layouts.noor-app')

@section('title', __('Home').' · Rihla')

@php $navActive = 'home'; @endphp

@section('content')
<div x-data="homePage()" x-init="load()" style="display: flex; flex-direction: column; gap: 18px;">

    <section class="noor-hero-panel">
        <header style="display: flex; align-items: center; gap: 12px;">
            <a href="{{ route('profile') }}" aria-label="{{ __('Profile') }}" style="width: 44px; height: 44px; border-radius: 50%; background: var(--np-hero-accent); color: #061B1C; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 17px; flex-shrink: 0;">
                {{ auth()->check() ? mb_substr(auth()->user()->name, 0, 1) : '' }}@guest<x-app-icon name="user" :size="20" />@endguest
            </a>
            <div style="display: flex; flex-direction: column; flex-grow: 1; min-width: 0;">
                <span style="font-size: 13px; font-weight: 700; color: var(--np-hero-accent);">{{ __('Assalamu alaikum') }}</span>
                <span class="noor-display" style="font-size: 20px; line-height: 1.2; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ auth()->check() ? auth()->user()->name : __('Guest') }}</span>
            </div>
            <span class="noor-hero-chip"><x-app-icon name="flame" :size="16" /><span>{{ auth()->check() ? auth()->user()->currentStreak() : 0 }}</span></span>
            @auth
                @php $unread = auth()->user()->unreadNotifications()->count(); @endphp
                <a href="{{ route('notifications') }}" class="noor-hero-btn" style="position: relative;" aria-label="{{ $unread ? __(':count new notifications', ['count' => $unread]) : __('Notifications') }}">
                    <x-app-icon name="bell" :size="20" />
                    @if ($unread)
                        <span aria-hidden="true" style="position: absolute; top: -3px; right: -3px; min-width: 20px; height: 20px; padding: 0 4px; box-sizing: border-box; border-radius: 999px; border: 2px solid var(--np-hero); background: var(--np-danger); color: #fff; font-size: 10px; font-weight: 800; display: grid; place-items: center;">{{ $unread > 9 ? '9+' : $unread }}</span>
                    @endif
                </a>
            @else
                <button type="button" @click="$dispatch('rihla:open-chat')" class="noor-hero-btn" aria-label="{{ \App\Models\Setting::chatEnabled() ? __('Ask Rihla') : __('Search') }}"><x-app-icon name="search" :size="20" /></button>
            @endauth
        </header>
        <h1 class="noor-display" style="margin: 0; font-size: 30px; line-height: 1.15;">{{ __('Your journey,') }}<br><span style="color: var(--np-hero-accent);">{{ __('one step at a time.') }}</span></h1>
    </section>

    @auth
    @include('auth.partials.status')

    {{-- Until the email is confirmed (only required in strict mode, see cms.require_verified_email). --}}
    @if (! auth()->user()->hasVerifiedEmail() && ! auth()->user()->canWriteContent())
        <div class="noor-card" style="border-radius: 16px; padding: 14px; display: flex; flex-direction: column; gap: 10px;">
            <div style="display: flex; gap: 12px; align-items: flex-start;">
                <span class="noor-icon-tile" style="width: 40px; height: 40px; border-radius: 12px; flex-shrink: 0; color: var(--np-primary-text);"><x-app-icon name="mail" :size="20" /></span>
                <span style="display: flex; flex-direction: column; gap: 3px; min-width: 0;">
                    <span style="font-weight: 800; font-size: 15px;">{{ __('Confirm your email') }}</span>
                    <span style="font-size: 14px; line-height: 1.45; color: var(--np-text-muted); overflow-wrap: anywhere;">{{ __('We sent a link to :email. It keeps your account safe and lets you reset your password.', ['email' => auth()->user()->email]) }}</span>
                </span>
            </div>
            <div style="display: flex; gap: 8px;">
                <form method="POST" action="{{ route('verification.send') }}" style="margin: 0; flex: 1 1 0;">
                    @csrf
                    <button type="submit" class="noor-btn-secondary" style="width: 100%; height: 42px;">{{ __('Send the link again') }}</button>
                </form>
                <a href="{{ route('verification.notice') }}" class="noor-btn-secondary" style="flex: 1 1 0; height: 42px;">{{ __('Wrong email?') }}</a>
            </div>
        </div>
    @endif

    {{-- Gifts and messages from the team (they're also sent to the phone). Tap × to dismiss. --}}
    <div x-data="{
            notices: [],
            async init() { try { this.notices = (await apiFetch('/api/v1/me/notices')).data; } catch (e) {} },
            dismiss(notice) {
                this.notices = this.notices.filter(n => n.id !== notice.id);
                apiFetch('/api/v1/me/notices/' + notice.id + '/read', { method: 'POST' }).catch(() => {});
            },
        }" x-show="notices.length" x-cloak style="display: flex; flex-direction: column; gap: 10px;">
        <template x-for="notice in notices" :key="notice.id">
            <div class="noor-card" role="status" style="position: relative; border-radius: 16px; padding: 14px 44px 14px 14px; display: flex; gap: 12px; align-items: flex-start; border: 1.5px solid var(--np-accent);">
                <span class="noor-icon-tile" style="width: 40px; height: 40px; border-radius: 12px; flex-shrink: 0; color: var(--np-accent);" x-html="noorIcon(notice.kind === 'gift' ? 'gift' : 'megaphone', 20)"></span>
                <span style="display: flex; flex-direction: column; gap: 3px; min-width: 0;">
                    <span style="font-weight: 800; font-size: 15px;" x-text="notice.title"></span>
                    <span style="font-size: 14px; line-height: 1.45; color: var(--np-text-muted);" x-text="notice.body"></span>
                </span>
                <button type="button" @click="dismiss(notice)" :aria-label="t('Close')" style="position: absolute; top: 8px; right: 8px; width: 32px; height: 32px; border: 0; border-radius: 50%; background: transparent; color: var(--np-text-muted); display: grid; place-items: center; cursor: pointer;"><x-app-icon name="x" :size="16" /></button>
            </div>
        </template>
    </div>

    <template x-if="loadingContinue">
        <div class="noor-skeleton" style="height: 128px; border-radius: 16px;"></div>
    </template>
    <template x-if="!loadingContinue && continueLesson">
        <a :href="noorUrl('/lessons/' + continueLesson.id)" class="noor-card" style="border-radius: 16px; padding: 14px; display: flex; flex-direction: column; gap: 14px;">
            <div style="display: flex; gap: 14px; align-items: center;">
                <template x-if="continueLesson.cover_image_url">
                    <img loading="lazy" decoding="async" :src="continueLesson.cover_image_url" alt="" style="width: 76px; height: 76px; border-radius: 12px; object-fit: cover; flex-shrink: 0;">
                </template>
                <template x-if="!continueLesson.cover_image_url">
                    <span class="noor-icon-tile" style="width: 76px; height: 76px; border-radius: 12px;"><x-app-icon name="book-open" :size="28" /></span>
                </template>
                <div style="display: flex; flex-direction: column; gap: 4px; flex-grow: 1; min-width: 0;">
                    <span class="noor-eyebrow" style="font-size: 12px;" x-text="continueLesson.started ? t('Last stopped') : t('Start here')"></span>
                    <span class="noor-display" style="font-size: 19px; line-height: 1.25;" x-text="continueLesson.title"></span>
                    <span style="font-size: 13px; color: var(--np-text-muted);" x-text="continueLesson.path_title + ' · ' + continueLesson.progress_label"></span>
                </div>
                <span style="width: 48px; height: 48px; border-radius: 50%; background: var(--np-primary); color: var(--np-on-primary); display: flex; align-items: center; justify-content: center; flex-shrink: 0;" :aria-label="continueLesson.started ? t('Continue where you stopped') : t('Start your first lesson')"><x-app-icon name="play" :size="18" /></span>
            </div>
            <div class="noor-progress-track thin"><div class="noor-progress-fill" :style="'width:' + continueLesson.progress_percent + '%'"></div></div>
        </a>
    </template>
    <template x-if="!loadingContinue && continueError">
        <button type="button" @click="loadContinue()" class="noor-card" style="border-radius: 16px; padding: 18px; display: flex; align-items: center; justify-content: space-between; gap: 12px; width: 100%; color: var(--np-text); text-align: left; cursor: pointer;">
            <span style="display: flex; flex-direction: column; gap: 2px;"><span style="font-weight: 700;">{{ __('We couldn\'t load your progress') }}</span><span style="font-size: 13px; color: var(--np-text-muted);" x-text="continueError"></span></span>
            <span style="font-weight: 800; color: var(--np-primary-text); flex-shrink: 0;">{{ __('Retry') }}</span>
        </button>
    </template>
    <template x-if="!loadingContinue && !continueError && !continueLesson">
        <div class="noor-card" style="border-radius: 16px; padding: 20px; text-align: center;">
            <div style="height: 40px; width: 40px; border-radius: 50%; background: var(--np-success-soft); color: var(--np-success); display: flex; align-items: center; justify-content: center; margin: 0 auto 8px;">
                <x-app-icon name="check-circle" :size="20" />
            </div>
            <p style="font-weight: 700; margin: 0;">{{ __('You\'ve completed every lesson!') }}</p>
            <p style="font-size: 13px; color: var(--np-text-muted); margin: 4px 0 0;">{{ __('Check back soon for new chapters.') }}</p>
        </div>
    </template>
    @else
    <a href="{{ route('login') }}" class="noor-card" style="border-radius: 16px; padding: 18px; display: flex; align-items: center; justify-content: space-between; gap: 12px;">
        <span style="display: flex; flex-direction: column; gap: 4px;">
            <span class="noor-display" style="font-size: 19px;">{{ __('Log in to track your journey') }}</span>
            <span style="font-size: 13px; color: var(--np-text-muted);">{{ __('Your lessons, streak and daily tasks — saved.') }}</span>
        </span>
        <span style="width: 44px; height: 44px; border-radius: 50%; background: var(--np-primary); color: var(--np-on-primary); display: flex; align-items: center; justify-content: center; flex-shrink: 0;"><x-app-icon name="arrow-right" :size="18" /></span>
    </a>
    @endauth

    {{-- Today's reminder: one short lesson piece a day (App\Support\DailyReminders) --}}
    @if ($reminder ?? null)
    <a href="{{ route('lessons.show', $reminder['lesson_id']) }}" class="noor-card" style="border-radius: 16px; padding: 16px; display: flex; flex-direction: column; gap: 10px;">
        <span style="display: flex; align-items: center; gap: 8px;">
            <span class="noor-icon-tile" style="width: 32px; height: 32px; border-radius: 10px; background: var(--np-accent-soft); color: var(--np-accent);"><x-app-icon name="heart" :size="16" /></span>
            <span class="noor-eyebrow" style="font-size: 12px;">{{ __("Today's reminder") }}</span>
        </span>
        <span class="noor-display" style="font-size: 18px; line-height: 1.3;">{{ $reminder['title'] }}</span>
        <span style="font-size: 14.5px; line-height: 1.6; color: var(--np-text-muted); display: -webkit-box; -webkit-line-clamp: 5; -webkit-box-orient: vertical; overflow: hidden;">{{ $reminder['text'] }}</span>
        @if ($reminder['action'])
        <span style="border-radius: 12px; padding: 10px 12px; background: var(--np-surface-2); display: flex; flex-direction: column; gap: 3px;">
            <span style="font-size: 12px; font-weight: 800; color: var(--np-primary-text);">{{ __('Try it today') }}</span>
            <span style="font-size: 13.5px; line-height: 1.5;">{{ $reminder['action'] }}</span>
        </span>
        @endif
        <span style="display: flex; align-items: center; justify-content: space-between; gap: 8px; font-size: 13px;">
            <span style="color: var(--np-text-muted); min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">{{ $reminder['path_title'] }}</span>
            <span style="font-weight: 800; color: var(--np-primary-text); display: flex; align-items: center; gap: 4px; flex-shrink: 0;">{{ __('Read the lesson') }}<x-app-icon name="chevron-right" :size="14" /></span>
        </span>
    </a>
    @endif

    {{-- Quick actions --}}
    <nav style="display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px;" aria-label="{{ __('Quick actions') }}">
        @foreach ([
            ['href' => route('courses.index'), 'label' => __('Courses'), 'icon' => 'graduation-cap'],
            ['href' => route('checklist'), 'label' => __('Daily'), 'icon' => 'square-check'],
            ['href' => route('guides.index'), 'label' => __('Guides'), 'icon' => 'book-open'],
            // Mentors only while switched on in the admin; otherwise Search keeps the row of four.
            \App\Models\Setting::mentorsEnabled()
                ? ['href' => route('mentors'), 'label' => __('Mentors'), 'icon' => 'message-circle']
                : ['href' => route('search'), 'label' => __('Search'), 'icon' => 'search'],
        ] as $action)
            <a href="{{ $action['href'] }}" style="display: flex; flex-direction: column; align-items: center; gap: 6px; text-align: center;">
                <span class="noor-icon-tile noor-card" style="width: 56px; height: 56px; border-radius: 16px; background: var(--np-surface); color: var(--np-accent);"><x-app-icon :name="$action['icon']" :size="24" /></span>
                <span style="font-size: 12.5px; font-weight: 600; line-height: 1.2;">{{ $action['label'] }}</span>
            </a>
        @endforeach
    </nav>

    <div style="display: flex; align-items: center; justify-content: space-between; gap: 12px;">
        <h2 class="noor-display" style="margin: 0; font-size: 20px;">{{ __('Your courses') }}</h2>
        <a href="{{ route('courses.index') }}" class="noor-pill-link">{{ __('See all') }}<x-app-icon name="chevron-right" :size="14" /></a>
    </div>

    <template x-if="loadingPaths">
        <div style="display: flex; gap: 12px; margin-right: -20px; overflow-x: hidden;">
            <div style="flex-shrink: 0; width: 156px; height: 160px; border-radius: 16px; background: var(--np-surface-2);" class="animate-pulse"></div>
            <div style="flex-shrink: 0; width: 156px; height: 160px; border-radius: 16px; background: var(--np-surface-2);" class="animate-pulse"></div>
        </div>
    </template>

    <div class="noor-hscroll noor-scrollbar-none" x-cloak x-show="!loadingPaths" style="margin-right: -20px;">
        <template x-for="path in paths" :key="path.id">
            <a :href="noorUrl('/paths/' + path.id)" class="noor-card" style="width: 156px; border-radius: 16px; overflow: hidden; display: flex; flex-direction: column;">
                <template x-if="path.cover_image_url">
                    <img loading="lazy" decoding="async" :src="path.cover_image_url" style="width: 156px; height: 96px; object-fit: cover; display: block;">
                </template>
                <template x-if="!path.cover_image_url">
                    <div style="width: 156px; height: 96px; background: var(--np-placeholder);"></div>
                </template>
                <div style="padding: 12px; display: flex; flex-direction: column; gap: 8px;">
                    <div style="font-weight: 700; font-size: 15px; line-height: 1.2;" x-text="path.title"></div>
                    <div class="noor-progress-track" style="height: 6px;"><div class="noor-progress-fill" :style="'width:' + progressPercent(path) + '%'"></div></div>
                    <div style="font-size: 12px; color: var(--np-text-muted);" x-text="t(':done / :total lessons', { done: completedCount(path), total: lessonCount(path) })"></div>
                </div>
            </a>
        </template>
    </div>

    <template x-if="guides.length > 0">
        <div x-cloak style="display: flex; flex-direction: column; gap: 12px;">
            <div style="display: flex; align-items: center; justify-content: space-between; gap: 12px;">
                <h2 class="noor-display" style="margin: 0; font-size: 20px;">{{ __('Guides') }}</h2>
                <a href="{{ route('guides.index') }}" class="noor-pill-link">{{ __('See all') }}<x-app-icon name="chevron-right" :size="14" /></a>
            </div>
            <div class="noor-hscroll noor-scrollbar-none" style="margin-right: -20px;">
                <template x-for="g in guides" :key="g.id">
                    <a :href="noorUrl('/guides/' + g.slug)" class="noor-card" style="width: 200px; border-radius: 16px; overflow: hidden; display: flex; flex-direction: column;">
                        <template x-if="g.cover_image_url">
                            <img loading="lazy" decoding="async" :src="g.cover_image_url" alt="" style="width: 200px; height: 96px; object-fit: cover; display: block;">
                        </template>
                        <template x-if="!g.cover_image_url">
                            <div style="width: 200px; height: 96px; background: var(--np-placeholder);"></div>
                        </template>
                        <div style="padding: 12px; display: flex; flex-direction: column; gap: 4px;">
                            <span style="font-size: 10.5px; font-weight: 800; letter-spacing: 0.8px; text-transform: uppercase; color: var(--np-primary-text);" x-text="g.category_label + (g.step_count ? ' · ' + t(':count steps', { count: g.step_count }) : '')"></span>
                            <span style="font-weight: 800; font-size: 15px; line-height: 1.25;" x-text="g.title"></span>
                        </div>
                    </a>
                </template>
            </div>
        </div>
    </template>

    <template x-if="!loadingAnnouncements && announcements.length > 0">
        <div x-cloak style="display: flex; flex-direction: column; gap: 12px;">
            <h2 class="noor-display" style="margin: 0; font-size: 20px;">{{ __('Announcements') }}</h2>
            <div class="noor-hscroll noor-scrollbar-none" style="margin-right: -20px;">
                <template x-for="a in announcements" :key="a.id">
                    <div class="noor-card" style="width: 240px; border-radius: 16px; overflow: hidden; display: flex; flex-direction: column;">
                        <div style="position: relative; height: 110px;">
                            <template x-if="a.image">
                                <img loading="lazy" decoding="async" :src="a.image" style="width: 100%; height: 110px; object-fit: cover; display: block;">
                            </template>
                            <template x-if="!a.image">
                                <div style="width: 100%; height: 110px; background: var(--np-placeholder);"></div>
                            </template>
                            <div style="position: absolute; left: 10px; top: 10px; display: flex; align-items: center; gap: 5px; height: 24px; padding: 0 10px; border-radius: 999px; background: var(--np-overlay); font-size: 10.5px; font-weight: 800; letter-spacing: 0.5px; text-transform: uppercase; color: #fff;">
                                <x-app-icon name="megaphone" :size="12" />
                                <span>{{ __('Announcement') }}</span>
                            </div>
                        </div>
                        <div style="padding: 12px; display: flex; flex-direction: column; gap: 6px;">
                            <span style="font-weight: 800; font-size: 14px; line-height: 1.25;" x-text="a.title"></span>
                            <span style="font-size: 12.5px; color: var(--np-text-muted); line-height: 1.4; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden;" x-text="a.caption"></span>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </template>
</div>
@endsection

@section('scripts')
<script>
    function homePage() {
        return {
            paths: [],
            continueLesson: null,
            continueError: '',
            announcements: [],
            guides: [],
            loadingPaths: true,
            loadingAnnouncements: true,
            loadingContinue: {{ auth()->check() ? 'true' : 'false' }},
            async load() {
                this.loadPaths();
                this.loadAnnouncements();
                this.loadGuides();
                @auth
                this.loadContinue();
                @endauth
            },
            async loadAnnouncements() {
                try {
                    const res = await apiFetch('/api/v1/announcements');
                    this.announcements = res.data;
                } finally {
                    this.loadingAnnouncements = false;
                }
            },
            async loadGuides() {
                try {
                    const res = await apiFetch('/api/v1/guides');
                    // Featured guides first, then the rest in admin order.
                    this.guides = [...res.data.filter(g => g.is_featured), ...res.data.filter(g => !g.is_featured)].slice(0, 8);
                } catch (e) { /* the section simply stays hidden */ }
            },
            async loadPaths() {
                try {
                    const res = await apiFetch('/api/v1/paths');
                    this.paths = res.data;
                } finally {
                    this.loadingPaths = false;
                }
            },
            async loadContinue() {
                this.loadingContinue = true;
                this.continueError = '';
                try {
                    const res = await apiFetch('/api/v1/me/continue');
                    this.continueLesson = res.data;
                } catch (e) {
                    // Never fall through to "You've completed every lesson!" on a failed request.
                    this.continueError = noorErrorMessage(e);
                } finally {
                    this.loadingContinue = false;
                }
            },
            lessonCount(path) {
                return path.levels.reduce((sum, level) => sum + level.lessons.length, 0);
            },
            completedCount(path) {
                return path.levels.reduce((sum, level) => sum + level.lessons.filter(l => l.completed).length, 0);
            },
            progressPercent(path) {
                const total = this.lessonCount(path);
                return total > 0 ? Math.round((this.completedCount(path) / total) * 100) : 0;
            },
        };
    }
</script>
@endsection
