@extends('layouts.noor-immersive')

@section('title', __('Level complete').' · Rihla')

@section('content')
<div x-data="completePage({{ $lessonId }})" x-init="load()" style="position: relative; min-height: 100vh; box-sizing: border-box; padding: 20px 20px 24px; display: flex; flex-direction: column; align-items: center; gap: 18px;">

    <template x-if="loading">
        <div style="width: 100%; display: flex; flex-direction: column; gap: 16px; align-items: center; padding-top: 40px;">
            <div style="height: 100px; width: 100px; border-radius: 50%; background: var(--np-surface-2);" class="animate-pulse"></div>
            <div style="height: 100px; width: 100%; border-radius: 16px; background: var(--np-surface-2);" class="animate-pulse"></div>
        </div>
    </template>

    <template x-if="!loading">
        <div x-cloak style="width: 100%; display: flex; flex-direction: column; align-items: center; gap: 18px; min-height: calc(100vh - 44px);">
            <section class="noor-hero-panel" style="align-self: stretch; align-items: center; text-align: center; gap: 12px; padding-top: calc(36px + env(safe-area-inset-top));">
                <div style="width: 104px; height: 104px; border-radius: 50%; border: 1.5px solid rgba(212,166,70,0.45); display: flex; align-items: center; justify-content: center;">
                    <div :style="'width: 76px; height: 76px; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #0B1220; background: ' + (passed ? 'var(--np-hero-accent)' : 'rgba(255,255,255,0.85)')">
                        <span x-show="passed" style="display: flex;"><x-app-icon name="check" :size="34" /></span>
                        <span x-show="!passed" style="display: flex;"><x-app-icon name="refresh" :size="30" /></span>
                    </div>
                </div>
                <span class="noor-eyebrow" x-text="eyebrow"></span>
                <h1 class="noor-display" style="margin: 0; font-size: 32px; line-height: 1.15;" x-text="passed ? (journeyDone ? t('Journey complete') : t('MashaAllah, well done')) : t('Almost there!')"></h1>
                <p class="noor-hero-sub" style="max-width: 300px;" x-text="summary"></p>
            </section>

            <section class="noor-card" style="align-self: stretch; border-radius: 16px; padding: 14px 4px; display: grid; grid-template-columns: repeat(3, minmax(0, 1fr));">
                <div style="display: flex; flex-direction: column; align-items: center; gap: 2px;">
                    <span class="noor-display" style="font-size: 22px;" x-text="scorePercent + '%'"></span>
                    <span style="font-size: 13px; color: var(--np-text-muted); font-weight: 600;">{{ __('Accuracy') }}</span>
                </div>
                <div style="display: flex; flex-direction: column; align-items: center; gap: 2px; border-left: 1px solid var(--np-border);">
                    <span class="noor-display" style="font-size: 22px;" x-text="t(':count days', { count: streakDays })"></span>
                    <span style="font-size: 13px; color: var(--np-text-muted); font-weight: 600;">{{ __('Current streak') }}</span>
                </div>
                <div style="display: flex; flex-direction: column; align-items: center; gap: 2px; border-left: 1px solid var(--np-border);">
                    <span class="noor-display" style="font-size: 22px;" x-text="elapsedLabel"></span>
                    <span style="font-size: 13px; color: var(--np-text-muted); font-weight: 600;">{{ __('Time') }}</span>
                </div>
            </section>

            <div class="noor-card" style="width: 100%; box-sizing: border-box; border-radius: 16px; padding: 14px 16px; display: flex; align-items: center; gap: 14px;">
                <span class="noor-icon-tile" style="background: var(--np-accent-soft); color: var(--np-accent);"><x-app-icon name="gem" :size="22" /></span>
                <div style="display: flex; flex-direction: column; flex-grow: 1;">
                    <span style="font-weight: 800; font-size: 16px;" x-text="t('+:count gems added to your bag', { count: gemsAwarded })"></span>
                    <span style="font-size: 13px; color: var(--np-text-muted);" x-text="'+' + xpEarned + ' ' + t('XP')"></span>
                </div>
                <span class="noor-display" style="font-size: 20px;" x-text="gemsTotal"></span>
            </div>

            <div style="flex-grow: 1;"></div>

            <div style="width: 100%; display: flex; flex-direction: column; gap: 12px;">
                <template x-if="passed">
                    <a :href="nextHref" class="noor-btn-primary">
                        <x-app-icon name="play" :size="18" /><span x-text="nextLabel"></span>
                    </a>
                </template>
                <template x-if="passed && journeyDone">
                    <a :href="noorUrl('/paths/' + pathId)" class="noor-btn-secondary">{{ __('See the finished journey') }}</a>
                </template>
                <template x-if="!passed">
                    <a :href="noorUrl('/lessons/' + lessonId + '/quiz')" class="noor-btn-primary">
                        <x-app-icon name="play" :size="18" /><span>{{ __('Try again') }}</span>
                    </a>
                </template>
                <a :href="noorUrl('/lessons/' + lessonId)" class="noor-btn-secondary">{{ __('Review lesson') }}</a>
            </div>

            {{-- After a passed quiz: offer the daily reminder once (never again after "Not now"). --}}
            <div x-data="{
                    show: false,
                    busy: false,
                    init() {
                        let dismissed = false;
                        try { dismissed = localStorage.getItem('rihla-reminder-offer') === 'no'; } catch (e) {}
                        this.show = noorPush.supported() && Notification.permission === 'default' && !dismissed;
                    },
                    async accept() {
                        this.busy = true;
                        try {
                            if (await noorPush.enable()) {
                                await apiFetch('/api/v1/me/reminders', { method: 'POST', body: JSON.stringify({ enabled: true, hour: {{ (int) (auth()->user()?->reminder_hour ?? 19) }} }) });
                                document.dispatchEvent(new CustomEvent('rihla:notice', { detail: { text: t('Reminders are on.'), icon: 'bell' } }));
                            }
                        } catch (e) {} finally { this.busy = false; this.show = false; }
                    },
                    later() {
                        try { localStorage.setItem('rihla-reminder-offer', 'no'); } catch (e) {}
                        this.show = false;
                    },
                }" x-show="show && passed" x-cloak class="noor-card" style="border-radius: 16px; padding: 16px; display: flex; flex-direction: column; gap: 12px;">
                <div style="display: flex; gap: 12px; align-items: flex-start;">
                    <span style="display: flex; color: var(--np-accent);"><x-app-icon name="bell" :size="22" /></span>
                    <div style="display: flex; flex-direction: column; gap: 4px;">
                        <span style="font-weight: 800; font-size: 16px;">{{ __('Keep your streak going?') }}</span>
                        <span style="font-size: 14px; line-height: 1.45; color: var(--np-text-muted);">{{ __('We\'ll send one reminder in the evening — only on days you haven\'t learned yet.') }}</span>
                    </div>
                </div>
                <div style="display: flex; gap: 8px;">
                    <button type="button" class="noor-btn-primary" style="flex: 1 1 0; height: 44px;" :disabled="busy" @click="accept()">{{ __('Remind me') }}</button>
                    <button type="button" class="noor-btn-secondary" style="flex: 1 1 0; height: 44px;" @click="later()">{{ __('Not now') }}</button>
                </div>
            </div>
        </div>
    </template>
</div>
@endsection

@section('scripts')
<script>
    function completePage(lessonId) {
        return {
            lessonId,
            loading: true,
            passed: false,
            scorePercent: 0,
            xpEarned: 0,
            gemsAwarded: 0,
            gemsTotal: 0,
            streakDays: 0,
            elapsedLabel: '0:00',
            eyebrow: '',
            summary: '',
            pathId: null,
            journeyDone: false,
            nextHref: '#',
            nextLabel: '',

            async load() {
                const raw = sessionStorage.getItem('noor_quiz_result_' + lessonId);
                const result = raw ? JSON.parse(raw) : { score_percent: 0, passed: false, points_awarded: 0, gems_awarded: 0, gems_total: 0, streak_days: 0, elapsed_seconds: 0 };

                this.passed = result.passed;
                this.scorePercent = result.score_percent;
                this.xpEarned = result.points_awarded;
                this.gemsAwarded = result.gems_awarded;
                this.gemsTotal = result.gems_total;
                this.streakDays = result.streak_days;

                const mins = Math.floor((result.elapsed_seconds || 0) / 60);
                const secs = (result.elapsed_seconds || 0) % 60;
                this.elapsedLabel = mins + ':' + String(secs).padStart(2, '0');

                try {
                    const lessonRes = await apiFetch('/api/v1/lessons/' + lessonId);
                    const lesson = lessonRes.data;
                    this.pathId = lesson.level.path.id;
                    this.eyebrow = lesson.level.path.title + ' · ' + t('Level :number', { number: lesson.position_in_path ?? '' });
                    this.nextHref = noorUrl('/paths/' + this.pathId);
                    this.nextLabel = t('Next level');

                    if (this.passed && result.offline) {
                        // Finished without a connection: the next lesson is worked out once it syncs.
                        this.summary = t('You now know :lesson.', { lesson: lesson.title }) + ' ' + t('Saved on this phone — it will sync when you are back online.');
                    } else if (this.passed) {
                        try {
                            const next = (await apiFetch('/api/v1/me/continue')).data;
                            // The next lesson lives in another journey (or there is none): this journey is finished.
                            this.journeyDone = !next || next.path_id !== this.pathId;
                            if (!this.journeyDone) {
                                this.summary = t('You now know :lesson. :next is unlocked.', { lesson: lesson.title, next: next.title });
                            } else if (next) {
                                this.eyebrow = lesson.level.path.title;
                                this.summary = t('You finished :journey. Your next journey: :next.', { journey: lesson.level.path.title, next: next.path_title });
                                this.nextHref = noorUrl('/paths/' + next.path_id);
                                this.nextLabel = t('Start next journey');
                            } else {
                                this.eyebrow = lesson.level.path.title;
                                this.summary = t('You\'ve finished every journey so far. New journeys are coming soon, in shaa Allah.');
                                this.nextHref = noorUrl('/');
                                this.nextLabel = t('Back to home');
                            }
                        } catch (e) {
                            this.summary = t('You now know :lesson.', { lesson: lesson.title });
                        }
                    } else {
                        this.summary = t('You scored :percent%. Review the lesson and try again.', { percent: this.scorePercent });
                    }
                } finally {
                    this.loading = false;
                }
            },
        };
    }
</script>
@endsection
