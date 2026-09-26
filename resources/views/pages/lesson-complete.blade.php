@extends('layouts.noor-immersive')

@section('title', __('Level complete').' · Noor Path')

@section('blobs')
    <div class="noor-blob" style="left: -120px; top: -80px; width: 420px; height: 420px; background: radial-gradient(circle at 40% 40%, var(--np-emerald), transparent 68%); opacity: 0.7;"></div>
    <div class="noor-blob" style="left: 160px; top: 220px; width: 380px; height: 380px; background: radial-gradient(circle at 40% 40%, var(--np-gold), transparent 68%); opacity: 0.45;"></div>
    <div class="noor-blob" style="left: -160px; top: 520px; width: 420px; height: 420px; background: radial-gradient(circle at 40% 40%, var(--np-violet), transparent 68%); opacity: 0.8;"></div>
    <div class="noor-blob" style="left: 200px; top: 640px; width: 300px; height: 300px; background: radial-gradient(circle at 40% 40%, var(--np-cyan), transparent 68%); opacity: 0.5;"></div>
@endsection

@section('content')
<div x-data="completePage({{ $lessonId }})" x-init="load()" style="position: relative; min-height: 100vh; box-sizing: border-box; padding: 64px 20px 24px; display: flex; flex-direction: column; align-items: center; gap: 22px;">

    <template x-if="loading">
        <div style="width: 100%; display: flex; flex-direction: column; gap: 16px; align-items: center; padding-top: 40px;">
            <div style="height: 100px; width: 100px; border-radius: 50%; background: rgba(255,255,255,0.06);" class="animate-pulse"></div>
            <div style="height: 100px; width: 100%; border-radius: 24px; background: rgba(255,255,255,0.06);" class="animate-pulse"></div>
        </div>
    </template>

    <template x-if="!loading">
        <div x-cloak style="width: 100%; display: flex; flex-direction: column; align-items: center; gap: 22px;">
            <div style="display: flex; align-items: flex-end; gap: 6px; height: 110px;">
                <div style="transform: rotate(-14deg); display: flex;"><svg width="72" height="72" viewBox="0 0 24 24" fill="#FFC857" stroke="#B7791F" stroke-width="1.5" stroke-linejoin="round" aria-hidden="true"><path d="M12 2.5l2.9 6 6.6.9-4.8 4.6 1.2 6.5L12 17.4l-5.9 3.1 1.2-6.5L2.5 9.4l6.6-.9z"></path></svg></div>
                <div style="display: flex; margin-bottom: 26px;"><svg width="100" height="100" viewBox="0 0 24 24" fill="#FFC857" stroke="#B7791F" stroke-width="1.5" stroke-linejoin="round" aria-hidden="true"><path d="M12 2.5l2.9 6 6.6.9-4.8 4.6 1.2 6.5L12 17.4l-5.9 3.1 1.2-6.5L2.5 9.4l6.6-.9z"></path></svg></div>
                <div style="transform: rotate(14deg); display: flex;"><svg width="72" height="72" viewBox="0 0 24 24" fill="#FFC857" stroke="#B7791F" stroke-width="1.5" stroke-linejoin="round" aria-hidden="true"><path d="M12 2.5l2.9 6 6.6.9-4.8 4.6 1.2 6.5L12 17.4l-5.9 3.1 1.2-6.5L2.5 9.4l6.6-.9z"></path></svg></div>
            </div>

            <div style="display: flex; flex-direction: column; align-items: center; gap: 8px; text-align: center;">
                <span style="font-size: 13px; font-weight: 700; letter-spacing: 1.5px; text-transform: uppercase; color: var(--np-gold-soft);" x-text="eyebrow"></span>
                <h1 class="noor-display" style="margin: 0; font-size: 40px; line-height: 1.02;" x-text="passed ? t('MashaAllah!') : t('Almost there!')"></h1>
                <h1 class="noor-display" style="margin: 0; font-size: 40px; line-height: 1.02;" x-text="passed ? (journeyDone ? t('Journey complete') : t('Level complete')) : t('Try again')"></h1>
                <p style="margin: 0; font-size: 16px; color: var(--np-text-muted); max-width: 280px; line-height: 1.45;" x-text="summary"></p>
            </div>

            <div style="display: flex; gap: 10px; width: 100%;">
                <div class="noor-glass" style="flex: 1 1 0; border-radius: 20px; padding: 14px 8px; display: flex; flex-direction: column; align-items: center; gap: 4px;">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#FFC857" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M13 2 4 14h7l-1 8 9-12h-7z"></path></svg>
                    <span class="noor-display" style="font-size: 20px;" x-text="'+' + xpEarned"></span>
                    <span style="font-size: 12px; color: var(--np-text-muted); font-weight: 600;">{{ __('XP') }}</span>
                </div>
                <div class="noor-glass" style="flex: 1 1 0; border-radius: 20px; padding: 14px 8px; display: flex; flex-direction: column; align-items: center; gap: 4px;">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#86EFAC" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><circle cx="12" cy="12" r="5"></circle><circle cx="12" cy="12" r="1"></circle></svg>
                    <span class="noor-display" style="font-size: 20px;" x-text="scorePercent + '%'"></span>
                    <span style="font-size: 12px; color: var(--np-text-muted); font-weight: 600;">{{ __('Accuracy') }}</span>
                </div>
                <div class="noor-glass" style="flex: 1 1 0; border-radius: 20px; padding: 14px 8px; display: flex; flex-direction: column; align-items: center; gap: 4px;">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#67E8F9" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3 2"></path></svg>
                    <span class="noor-display" style="font-size: 20px;" x-text="elapsedLabel"></span>
                    <span style="font-size: 12px; color: var(--np-text-muted); font-weight: 600;">{{ __('Time') }}</span>
                </div>
            </div>

            <div class="noor-glass" style="width: 100%; box-sizing: border-box; border-radius: 24px; padding: 14px 16px; display: flex; align-items: center; gap: 14px;">
                <div style="width: 48px; height: 48px; border-radius: 16px; background: rgba(255,138,61,0.2); display: flex; align-items: center; justify-content: center;">
                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#FF8A3D" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3c1 3 4 5 4 9a4 4 0 0 1-8 0c0-2 1-3 2-4 0 2 1 3 2 3 0-3-1-5 0-8z"></path></svg>
                </div>
                <div style="display: flex; flex-direction: column; flex-grow: 1;">
                    <span style="font-weight: 800; font-size: 16px;" x-text="t(':count-day streak', { count: streakDays })"></span>
                    <span style="font-size: 13px; color: var(--np-text-muted);" x-text="t('+:count gems added to your bag', { count: gemsAwarded })"></span>
                </div>
                <div style="display: flex; align-items: center; gap: 4px; font-weight: 800;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#67E8F9" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 3h12l4 6-10 12L2 9z"></path><path d="M2 9h20"></path><path d="M12 21 8 9l4-6 4 6-4 12"></path></svg>
                    <span x-text="gemsTotal"></span>
                </div>
            </div>

            <div style="flex-grow: 1;"></div>

            <div style="width: 100%; display: flex; flex-direction: column; gap: 12px;">
                <template x-if="passed">
                    <a :href="nextHref" class="noor-gold-btn" style="height: 58px; border-radius: 20px;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="#1A1033" aria-hidden="true"><path d="M8 5v14l11-7z"></path></svg><span x-text="nextLabel"></span>
                    </a>
                </template>
                <template x-if="passed && journeyDone">
                    <a :href="noorUrl('/paths/' + pathId)" class="noor-glass" style="height: 54px; border-radius: 20px; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 16px;">{{ __('See the finished journey') }}</a>
                </template>
                <template x-if="!passed">
                    <a :href="noorUrl('/lessons/' + lessonId + '/quiz')" class="noor-gold-btn" style="height: 58px; border-radius: 20px;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="#1A1033" aria-hidden="true"><path d="M8 5v14l11-7z"></path></svg><span>{{ __('Try again') }}</span>
                    </a>
                </template>
                <a :href="noorUrl('/lessons/' + lessonId)" class="noor-glass" style="height: 54px; border-radius: 20px; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 16px;">{{ __('Review lesson') }}</a>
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

                    if (this.passed) {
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
