@extends('layouts.noor-app')

@section('title', __('Home').' · Noor Path')

@php $navActive = 'home'; @endphp

@section('blobs')
    <div class="noor-blob" style="left: 190px; top: -120px; width: 360px; height: 360px; background: radial-gradient(circle at 40% 40%, var(--np-emerald), transparent 68%); opacity: 0.75;"></div>
    <div class="noor-blob" style="left: -150px; top: 240px; width: 380px; height: 380px; background: radial-gradient(circle at 40% 40%, var(--np-violet), transparent 68%); opacity: 0.8;"></div>
    <div class="noor-blob" style="left: 160px; top: 560px; width: 380px; height: 380px; background: radial-gradient(circle at 40% 40%, var(--np-cyan), transparent 68%); opacity: 0.55;"></div>
    <div class="noor-blob" style="left: -60px; top: 700px; width: 260px; height: 260px; background: radial-gradient(circle at 40% 40%, var(--np-gold), transparent 68%); opacity: 0.35;"></div>
@endsection

@section('content')
<div x-data="homePage()" x-init="load()" style="display: flex; flex-direction: column; gap: 18px;">

    <header style="display: flex; align-items: center; gap: 12px;">
        <div style="width: 46px; height: 46px; border-radius: 50%; background: radial-gradient(circle at 35% 30%, #D1FAE5, #10B981 60%, #065F46); display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 18px; box-shadow: 0 0 0 2px rgba(255,255,255,0.35);">
            {{ auth()->check() ? mb_substr(auth()->user()->name, 0, 1) : 'N' }}
        </div>
        <div style="display: flex; flex-direction: column; flex-grow: 1;">
            <span style="font-size: 13px; color: var(--np-text-muted);">{{ __('Assalamu alaikum') }}</span>
            <span style="font-size: 18px; font-weight: 700;">{{ auth()->check() ? auth()->user()->name : __('Guest') }}</span>
        </div>
        <div class="noor-chip noor-glass"><span style="display: flex; color: var(--np-flame);"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#FF8A3D" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3c1 3 4 5 4 9a4 4 0 0 1-8 0c0-2 1-3 2-4 0 2 1 3 2 3 0-3-1-5 0-8z"></path></svg></span><span>{{ auth()->check() ? auth()->user()->current_streak_days : 0 }}</span></div>
        <div class="noor-chip noor-glass"><span style="display: flex;"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#67E8F9" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 3h12l4 6-10 12L2 9z"></path><path d="M2 9h20"></path><path d="M12 21 8 9l4-6 4 6-4 12"></path></svg></span><span>{{ auth()->check() ? auth()->user()->gems_total : 0 }}</span></div>
    </header>

    <h1 class="noor-display" style="margin: 0; font-size: 32px; line-height: 1.08;">{{ __('Your journey,') }}<br><span style="color: var(--np-gold);">{{ __('one step at a time.') }}</span></h1>

    @auth
    <template x-if="loadingContinue">
        <div style="height: 260px; border-radius: 30px; background: rgba(255,255,255,0.06);" class="animate-pulse"></div>
    </template>
    <template x-if="!loadingContinue && continueLesson">
        <section class="noor-glass" style="border-radius: 30px; overflow: hidden; display: flex; flex-direction: column;">
            <div style="position: relative; height: 150px;">
                <template x-if="continueLesson.cover_image_url">
                    <img loading="lazy" decoding="async" :src="continueLesson.cover_image_url" style="width: 100%; height: 150px; object-fit: cover; display: block;">
                </template>
                <template x-if="!continueLesson.cover_image_url">
                    <div style="width: 100%; height: 150px; background: linear-gradient(135deg, #10B981, #7C3AED);"></div>
                </template>
                <div style="position: absolute; left: 12px; top: 12px; display: flex; align-items: center; gap: 6px; height: 30px; padding: 0 12px; border-radius: 999px; background: rgba(13,10,31,0.55); backdrop-filter: blur(12px); border: 1px solid rgba(255,255,255,0.22); font-size: 12px; font-weight: 700;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3 2"></path></svg><span x-text="continueLesson.started ? t('Last stopped') : t('Start here')"></span>
                </div>
            </div>
            <div style="padding: 16px 18px 18px; display: flex; flex-direction: column; gap: 12px;">
                <div style="display: flex; flex-direction: column; gap: 4px;">
                    <span style="font-size: 12px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; color: var(--np-text-muted);" x-text="continueLesson.path_title + ' · ' + continueLesson.level_title"></span>
                    <span class="noor-display" style="font-size: 22px;" x-text="continueLesson.title"></span>
                </div>
                <div style="display: flex; align-items: center; gap: 10px;">
                    <div style="flex-grow: 1;" class="noor-progress-track"><div class="noor-progress-fill" :style="'width:' + continueLesson.progress_percent + '%'"></div></div>
                    <span style="font-size: 13px; font-weight: 700;" x-text="continueLesson.progress_label"></span>
                </div>
                <a :href="noorUrl('/lessons/' + continueLesson.id)" class="noor-gold-btn">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="#1A1033" aria-hidden="true"><path d="M8 5v14l11-7z"></path></svg><span x-text="continueLesson.started ? t('Continue where you stopped') : t('Start your first lesson')"></span>
                </a>
            </div>
        </section>
    </template>
    <template x-if="!loadingContinue && continueError">
        <button type="button" @click="loadContinue()" class="noor-glass" style="border-radius: 26px; padding: 18px; display: flex; align-items: center; justify-content: space-between; gap: 12px; width: 100%; color: #fff; text-align: left; cursor: pointer;">
            <span style="display: flex; flex-direction: column; gap: 2px;"><span style="font-weight: 700;">{{ __('We couldn\'t load your progress') }}</span><span style="font-size: 13px; color: var(--np-text-muted);" x-text="continueError"></span></span>
            <span style="font-weight: 800; color: var(--np-gold-soft); flex-shrink: 0;">{{ __('Retry') }}</span>
        </button>
    </template>
    <template x-if="!loadingContinue && !continueError && !continueLesson">
        <div class="noor-glass" style="border-radius: 26px; padding: 20px; text-align: center;">
            <div style="height: 40px; width: 40px; border-radius: 50%; background: rgba(52,211,153,0.15); color: var(--np-emerald-light); display: flex; align-items: center; justify-content: center; margin: 0 auto 8px;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            </div>
            <p style="font-weight: 700; margin: 0;">{{ __('You\'ve completed every lesson!') }}</p>
            <p style="font-size: 12px; color: var(--np-text-muted); margin: 4px 0 0;">{{ __('Check back soon for new chapters.') }}</p>
        </div>
    </template>
    @else
    <a href="{{ route('login') }}" class="noor-glass" style="border-radius: 26px; padding: 18px; display: flex; align-items: center; justify-content: space-between; gap: 12px;">
        <span style="font-weight: 700;">{{ __('Log in to track your journey') }}</span>
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 5l7 7-7 7"></path></svg>
    </a>
    @endauth

    <div style="display: flex; align-items: baseline; justify-content: space-between;">
        <h2 class="noor-display" style="margin: 0; font-size: 20px;">{{ __('Your courses') }}</h2>
        <a href="{{ route('courses.index') }}" style="font-size: 14px; font-weight: 700; color: var(--np-gold-soft);">{{ __('See all') }}</a>
    </div>

    <template x-if="loadingPaths">
        <div style="display: flex; gap: 12px; margin-right: -20px; overflow-x: hidden;">
            <div style="flex-shrink: 0; width: 156px; height: 160px; border-radius: 22px; background: rgba(255,255,255,0.06);" class="animate-pulse"></div>
            <div style="flex-shrink: 0; width: 156px; height: 160px; border-radius: 22px; background: rgba(255,255,255,0.06);" class="animate-pulse"></div>
        </div>
    </template>

    <div class="noor-hscroll noor-scrollbar-none" x-cloak x-show="!loadingPaths" style="margin-right: -20px;">
        <template x-for="path in paths" :key="path.id">
            <a :href="noorUrl('/paths/' + path.id)" class="noor-glass" style="width: 156px; border-radius: 22px; overflow: hidden; display: flex; flex-direction: column;">
                <template x-if="path.cover_image_url">
                    <img loading="lazy" decoding="async" :src="path.cover_image_url" style="width: 156px; height: 96px; object-fit: cover; display: block;">
                </template>
                <template x-if="!path.cover_image_url">
                    <div style="width: 156px; height: 96px; background: linear-gradient(135deg, #10B981, #7C3AED);"></div>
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
            <div style="display: flex; align-items: baseline; justify-content: space-between;">
                <h2 class="noor-display" style="margin: 0; font-size: 20px;">{{ __('Guides') }}</h2>
                <a href="{{ route('guides.index') }}" style="font-size: 14px; font-weight: 700; color: var(--np-gold-soft);">{{ __('See all') }}</a>
            </div>
            <div class="noor-hscroll noor-scrollbar-none" style="margin-right: -20px;">
                <template x-for="g in guides" :key="g.id">
                    <a :href="noorUrl('/guides/' + g.slug)" class="noor-glass" style="width: 200px; border-radius: 22px; overflow: hidden; display: flex; flex-direction: column;">
                        <template x-if="g.cover_image_url">
                            <img loading="lazy" decoding="async" :src="g.cover_image_url" alt="" style="width: 200px; height: 96px; object-fit: cover; display: block;">
                        </template>
                        <template x-if="!g.cover_image_url">
                            <div style="width: 200px; height: 96px; background: linear-gradient(135deg, #7C3AED, #10B981);"></div>
                        </template>
                        <div style="padding: 12px; display: flex; flex-direction: column; gap: 4px;">
                            <span style="font-size: 10.5px; font-weight: 800; letter-spacing: 0.8px; text-transform: uppercase; color: var(--np-gold-soft);" x-text="g.category_label + (g.step_count ? ' · ' + t(':count steps', { count: g.step_count }) : '')"></span>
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
                    <div class="noor-glass" style="width: 240px; border-radius: 22px; overflow: hidden; display: flex; flex-direction: column;">
                        <div style="position: relative; height: 110px;">
                            <template x-if="a.image">
                                <img loading="lazy" decoding="async" :src="a.image" style="width: 100%; height: 110px; object-fit: cover; display: block;">
                            </template>
                            <template x-if="!a.image">
                                <div style="width: 100%; height: 110px; background: linear-gradient(135deg, #7C3AED, #10B981);"></div>
                            </template>
                            <div style="position: absolute; left: 10px; top: 10px; display: flex; align-items: center; gap: 5px; height: 24px; padding: 0 10px; border-radius: 999px; background: rgba(13,10,31,0.6); backdrop-filter: blur(10px); font-size: 10.5px; font-weight: 800; letter-spacing: 0.5px; text-transform: uppercase; color: var(--np-gold-soft);">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 11v2a2 2 0 002 2h1l3 5V6L6 11H5a2 2 0 00-2 2zM11 8l8-4v16l-8-4"></path></svg>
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
