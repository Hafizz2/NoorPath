@extends('layouts.noor-immersive')

@section('title', __('Lesson').' · Rihla')

@section('content')
<div x-data="lessonPage({{ $lessonId }})" x-init="load()" @scroll.window="onScroll()">

    <template x-if="loading">
        <div style="padding: 90px 22px 0; display: flex; flex-direction: column; gap: 16px;">
            <div style="height: 260px; border-radius: 16px; background: var(--np-surface-2);" class="animate-pulse"></div>
            <div style="height: 100px; border-radius: 16px; background: var(--np-surface-2);" class="animate-pulse"></div>
        </div>
    </template>

    <template x-if="!loading && lesson">
        <div x-cloak style="padding: 16px 22px 130px; display: flex; flex-direction: column; gap: 22px;">
            <section class="noor-hero-panel" :class="lesson.content.some(b => b.type === 'hero') ? 'joined' : (lesson.cover_image_url ? '' : 'flat')" style="margin-left: -22px; margin-right: -22px; margin-top: -16px; padding-left: 22px; padding-right: 22px;">
                <header style="display: flex; align-items: center; gap: 10px;">
                    <span class="noor-float-back-spacer"></span>
                    <a :href="noorUrl('/paths/' + lesson.level.path.id)" aria-label="{{ __('Back to the journey') }}" class="noor-hero-btn noor-float-back"><x-app-icon name="chevron-left" :size="22" /></a>
                    <span class="noor-eyebrow" style="flex-grow: 1; min-width: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" x-text="lesson.level.title + ' · ' + t('Level :number', { number: lesson.position_in_path ?? '' })"></span>
                </header>
                {{-- Automatic title, unless the admin added a "Cover banner" block. --}}
                <template x-if="!lesson.content.some(b => b.type === 'hero')">
                    <div style="display: flex; flex-direction: column; gap: 8px;">
                        <h1 class="noor-display" style="margin: 0; font-size: 30px; line-height: 1.15;" x-text="lesson.title"></h1>
                        <p x-show="lesson.summary" class="noor-hero-sub" x-text="lesson.summary"></p>
                    </div>
                </template>
            </section>

            <div style="display: flex; flex-direction: column; gap: 22px;">
                <template x-if="lesson.cover_image_url && !lesson.content.some(b => b.type === 'hero')">
                    <img :src="lesson.cover_image_url" alt="" class="noor-card" style="width: 100%; height: 190px; object-fit: cover; border-radius: 16px; display: block; box-sizing: border-box; padding: 0;">
                </template>
                <article style="display: flex; flex-direction: column; gap: 22px;">
                    @include('partials.noor-article-blocks', ['blocks' => 'lesson.content', 'cover' => 'lesson.cover_image_url'])
                </article>

                {{-- Outline-only lessons (no content written yet). --}}
                <template x-if="lesson.content.length === 0">
                    <div class="noor-card" style="border-radius: 16px; padding: 20px; display: flex; flex-direction: column; align-items: center; gap: 10px; text-align: center;">
                        <x-app-icon name="pencil" :size="30" style="color: var(--np-accent)" />
                        <span style="font-weight: 800; font-size: 16px;" x-text="t('This lesson is being prepared')"></span>
                        <span style="font-size: 14px; line-height: 1.5; color: var(--np-text-muted);" x-text="t('Its full content is coming soon, in shaa Allah. You can mark it as done and continue.')"></span>
                    </div>
                </template>

                <template x-if="lesson.next_lesson">
                    <div style="display: flex; flex-direction: column; gap: 8px; padding-top: 6px; border-top: 1px solid var(--np-border);">
                        <span style="font-size: 12px; font-weight: 800; letter-spacing: 1px; text-transform: uppercase; color: var(--np-text-muted); padding-top: 16px;">{{ __('Up next') }}</span>
                        <span class="noor-display" style="font-size: 20px;" x-text="lesson.next_lesson.title"></span>
                    </div>
                </template>

                @guest
                <div class="noor-card" style="border-radius: 16px; padding: 16px; font-size: 14px; color: var(--np-primary-text);">
                    {!! __(':login to save your progress and take the quiz.', ['login' => '<a href="'.e(route('login')).'" style="font-weight: 800; text-decoration: underline;">'.e(__('Log in')).'</a>']) !!}
                </div>
                @endguest
            </div>

            @auth
            <template x-if="lesson.quiz && lesson.quiz.questions.length > 0">
                <div class="noor-card" style="position: fixed; left: 16px; right: 16px; bottom: 18px; max-width: 448px; margin: 0 auto; height: 68px; box-sizing: border-box; padding: 7px; border-radius: 16px; display: flex; z-index: 30;">
                    <a :href="noorUrl('/lessons/' + lesson.id + '/quiz' + (lesson.progress.quiz_answers ? '?review=1' : ''))" @click="markRead()" class="noor-btn-primary" style="">
                        <x-app-icon name="check" :size="18" />
                        <span x-text="lesson.progress.quiz_answers ? t('Review the quiz') : t('I\'m ready — take the quiz')"></span>
                    </a>
                </div>
            </template>
            <template x-if="(!lesson.quiz || lesson.quiz.questions.length === 0) && !lesson.progress.completed">
                <div class="noor-card" style="position: fixed; left: 16px; right: 16px; bottom: 18px; max-width: 448px; margin: 0 auto; height: 68px; box-sizing: border-box; padding: 7px; border-radius: 16px; display: flex; z-index: 30;">
                    <button type="button" @click="markComplete()" :disabled="marking" class="noor-btn-primary" style="">
                        <span>{{ __('Mark as complete') }}</span>
                    </button>
                </div>
            </template>
            @endauth
        </div>
    </template>
</div>
@endsection

@section('scripts')
<script>
    function lessonPage(lessonId) {
        return {
            lesson: null,
            loading: true,
            marking: false,
            readPct: 0,
            async load() {
                try {
                    const res = await apiFetch('/api/v1/lessons/' + lessonId);
                    this.lesson = res.data;
                } finally {
                    this.loading = false;
                }
            },
            onScroll() {
                const max = document.body.scrollHeight - window.innerHeight;
                this.readPct = max > 0 ? Math.min(100, Math.round((window.scrollY / max) * 100)) : 0;
                if (max > 0 && window.scrollY >= max - 160) this.markRead();
            },
            /** Read to the end: counts for today's streak (once a day per lesson). */
            markRead() {
                @auth
                const key = 'rihla-read-' + new Date().toISOString().slice(0, 10) + '-' + lessonId;
                try { if (sessionStorage.getItem(key)) return; sessionStorage.setItem(key, '1'); } catch (e) {}
                apiFetch('/api/v1/lessons/' + lessonId + '/read', { method: 'POST', offline: {} }).catch(() => {});
                @endauth
            },
            async markComplete() {
                this.marking = true;
                try {
                    const res = await apiFetch('/api/v1/lessons/' + lessonId + '/complete', { method: 'POST', offline: { points_awarded: 0 } });
                    this.lesson.progress.completed = true;
                    sessionStorage.setItem('noor_quiz_result_' + lessonId, JSON.stringify({
                        passed: true, score_percent: 100, points_awarded: res.points_awarded || 0, gems_awarded: 0,
                        gems_total: {{ auth()->user()?->gems_total ?? 0 }}, streak_days: {{ auth()->user()?->currentStreak() ?? 0 }}, elapsed_seconds: 0,
                        offline: !!res.queued,
                    }));
                    window.location.href = noorUrl('/lessons/' + lessonId + '/complete');
                } catch (e) {
                    alert(noorErrorMessage(e));
                } finally {
                    this.marking = false;
                }
            },
        };
    }
</script>
@endsection
