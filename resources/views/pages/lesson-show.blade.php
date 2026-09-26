@extends('layouts.noor-immersive')

@section('title', __('Lesson').' · Noor Path')

@section('blobs')
    <div class="noor-blob" style="left: 170px; top: -120px; width: 360px; height: 360px; background: radial-gradient(circle at 40% 40%, var(--np-cyan), transparent 68%); opacity: 0.45;"></div>
    <div class="noor-blob" style="left: -170px; top: 420px; width: 380px; height: 380px; background: radial-gradient(circle at 40% 40%, var(--np-violet), transparent 68%); opacity: 0.55;"></div>
    <div class="noor-blob" style="left: 180px; top: 700px; width: 360px; height: 360px; background: radial-gradient(circle at 40% 40%, var(--np-emerald), transparent 68%); opacity: 0.4;"></div>
@endsection

@section('content')
<div x-data="lessonPage({{ $lessonId }})" x-init="load()" @scroll.window="onScroll()">

    <template x-if="loading">
        <div style="padding: 90px 22px 0; display: flex; flex-direction: column; gap: 16px;">
            <div style="height: 260px; border-radius: 24px; background: rgba(255,255,255,0.06);" class="animate-pulse"></div>
            <div style="height: 100px; border-radius: 24px; background: rgba(255,255,255,0.06);" class="animate-pulse"></div>
        </div>
    </template>

    <template x-if="!loading && lesson">
        <div x-cloak style="padding: 16px 22px 130px; display: flex; flex-direction: column; gap: 22px;">
            <header class="noor-glass" style="position: sticky; top: 16px; height: 56px; box-sizing: border-box; padding: 0 6px; border-radius: 20px; display: flex; align-items: center; gap: 8px; overflow: hidden; z-index: 30; flex-shrink: 0;">
                <a :href="noorUrl('/paths/' + lesson.level.path.id)" aria-label="{{ __('Back to the journey') }}" style="width: 44px; height: 44px; border-radius: 15px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 5l-7 7 7 7"></path></svg>
                </a>
                <span style="flex-grow: 1; font-weight: 800; font-size: 15px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" x-text="lesson.title"></span>
            </header>

            <div style="display: flex; flex-direction: column; gap: 22px; margin-top: 18px;">
                {{-- Automatic header, unless the admin added a "Cover banner" block. --}}
                <template x-if="!lesson.content.some(b => b.type === 'hero')">
                    <div style="display: flex; flex-direction: column; gap: 10px;">
                        <template x-if="lesson.cover_image_url">
                            <img :src="lesson.cover_image_url" alt="" style="width: 100%; height: 190px; object-fit: cover; border-radius: 24px; display: block;">
                        </template>
                        <span style="font-size: 12px; font-weight: 800; letter-spacing: 1.2px; text-transform: uppercase; color: var(--np-gold-soft);" x-text="lesson.level.title + ' · ' + t('Level :number', { number: lesson.position_in_path ?? '' })"></span>
                        <h1 class="noor-display" style="margin: 0; font-size: 30px; line-height: 1.12; letter-spacing: -0.5px;" x-text="lesson.title"></h1>
                        <p x-show="lesson.summary" style="margin: 0; font-size: 16px; line-height: 1.55; color: var(--np-text-muted);" x-text="lesson.summary"></p>
                    </div>
                </template>

                <article style="display: flex; flex-direction: column; gap: 22px;">
                    @include('partials.noor-article-blocks', ['blocks' => 'lesson.content', 'cover' => 'lesson.cover_image_url'])
                </article>

                {{-- Outline-only lessons (no content written yet). --}}
                <template x-if="lesson.content.length === 0">
                    <div class="noor-glass" style="border-radius: 22px; padding: 20px; display: flex; flex-direction: column; align-items: center; gap: 10px; text-align: center;">
                        <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="#FFC857" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"></path><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"></path></svg>
                        <span style="font-weight: 800; font-size: 16px;" x-text="t('This lesson is being prepared')"></span>
                        <span style="font-size: 14px; line-height: 1.5; color: var(--np-text-muted);" x-text="t('Its full content is coming soon, in shaa Allah. You can mark it as done and continue.')"></span>
                    </div>
                </template>

                <template x-if="lesson.next_lesson">
                    <div style="display: flex; flex-direction: column; gap: 8px; padding-top: 6px; border-top: 1px solid rgba(255,255,255,0.14);">
                        <span style="font-size: 12px; font-weight: 800; letter-spacing: 1px; text-transform: uppercase; color: var(--np-text-muted); padding-top: 16px;">{{ __('Up next') }}</span>
                        <span class="noor-display" style="font-size: 20px;" x-text="lesson.next_lesson.title"></span>
                    </div>
                </template>

                @guest
                <div class="noor-glass" style="border-radius: 18px; padding: 16px; font-size: 14px; color: var(--np-gold-soft);">
                    {!! __(':login to save your progress and take the quiz.', ['login' => '<a href="'.e(route('login')).'" style="font-weight: 800; text-decoration: underline;">'.e(__('Log in')).'</a>']) !!}
                </div>
                @endguest
            </div>

            @auth
            <template x-if="lesson.quiz && lesson.quiz.questions.length > 0">
                <div class="noor-glass" style="position: fixed; left: 16px; right: 16px; bottom: 18px; max-width: 448px; margin: 0 auto; height: 68px; box-sizing: border-box; padding: 7px; border-radius: 24px; display: flex; z-index: 30;">
                    <a :href="noorUrl('/lessons/' + lesson.id + '/quiz')" class="noor-gold-btn" style="box-shadow: 0 4px 0 #D9962B;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#1A1033" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5L20 7"></path></svg>
                        <span x-text="lesson.progress.quiz_passed ? t('Review the quiz') : t('I\'m ready — take the quiz')"></span>
                    </a>
                </div>
            </template>
            <template x-if="(!lesson.quiz || lesson.quiz.questions.length === 0) && !lesson.progress.completed">
                <div class="noor-glass" style="position: fixed; left: 16px; right: 16px; bottom: 18px; max-width: 448px; margin: 0 auto; height: 68px; box-sizing: border-box; padding: 7px; border-radius: 24px; display: flex; z-index: 30;">
                    <button type="button" @click="markComplete()" :disabled="marking" class="noor-gold-btn" style="box-shadow: 0 4px 0 #D9962B;">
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
            },
            async markComplete() {
                this.marking = true;
                try {
                    const res = await apiFetch('/api/v1/lessons/' + lessonId + '/complete', { method: 'POST' });
                    this.lesson.progress.completed = true;
                    sessionStorage.setItem('noor_quiz_result_' + lessonId, JSON.stringify({
                        passed: true, score_percent: 100, points_awarded: res.points_awarded || 0, gems_awarded: 0,
                        gems_total: {{ auth()->user()?->gems_total ?? 0 }}, streak_days: {{ auth()->user()?->current_streak_days ?? 0 }}, elapsed_seconds: 0,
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
