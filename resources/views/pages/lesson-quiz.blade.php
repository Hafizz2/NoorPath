@extends('layouts.noor-immersive')

@section('title', __('Quiz').' · Noor Path')

@section('blobs')
    <div class="noor-blob" style="left: 170px; top: -120px; width: 360px; height: 360px; background: radial-gradient(circle at 40% 40%, var(--np-cyan), transparent 68%); opacity: 0.55;"></div>
    <div class="noor-blob" style="left: -170px; top: 280px; width: 380px; height: 380px; background: radial-gradient(circle at 40% 40%, var(--np-violet), transparent 68%); opacity: 0.8;"></div>
    <div class="noor-blob" style="left: 180px; top: 560px; width: 360px; height: 360px; background: radial-gradient(circle at 40% 40%, var(--np-emerald), transparent 68%); opacity: 0.55;"></div>
@endsection

@section('content')
<div x-data="quizPage({{ $lessonId }})" x-init="load()" style="position: relative; min-height: 100vh; box-sizing: border-box; padding: 20px 20px 24px; display: flex; flex-direction: column; gap: 16px;">

    <template x-if="loading">
        <div style="display: flex; flex-direction: column; gap: 16px; padding-top: 8px;">
            <div style="height: 44px; border-radius: 16px; background: rgba(255,255,255,0.06);" class="animate-pulse"></div>
            <div style="height: 150px; border-radius: 24px; background: rgba(255,255,255,0.06);" class="animate-pulse"></div>
        </div>
    </template>

    <template x-if="!loading && !finished && question">
        <div x-cloak style="display: flex; flex-direction: column; gap: 16px; flex-grow: 1;">
            <div style="display: flex; align-items: center; gap: 12px;">
                <a :href="noorUrl('/paths/' + pathId)" aria-label="{{ __('Close lesson') }}" class="noor-glass" style="width: 44px; height: 44px; border-radius: 16px; display: flex; align-items: center; justify-content: center;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 6l12 12"></path><path d="M18 6 6 18"></path></svg>
                </a>
                <div style="flex-grow: 1;" class="noor-progress-track" style="height: 12px;"><div class="noor-progress-fill" :style="'width:' + (((index) / questions.length) * 100) + '%'"></div></div>
            </div>

            <div style="display: flex; flex-direction: column; gap: 6px;">
                <span style="font-size: 12px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; color: var(--np-gold-soft);" x-text="eyebrow"></span>
                <h1 class="noor-display" style="margin: 0; font-size: clamp(22px, 6.5vw, 28px); line-height: 1.15; overflow-wrap: anywhere;" x-text="question.question"></h1>
            </div>

            <template x-if="question.image_url">
                <div class="noor-glass" style="border-radius: 24px; overflow: hidden; height: 150px;">
                    <img loading="lazy" decoding="async" :src="question.image_url" style="width: 100%; height: 150px; object-fit: cover; display: block;">
                </div>
            </template>

            <template x-if="question.note_text">
                <div style="border-radius: 20px; padding: 14px 16px; background: rgba(6,40,32,0.55); border: 1px solid rgba(110,231,183,0.3); display: flex; gap: 12px; align-items: flex-start;">
                    <span style="display: flex; padding-top: 2px;"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#6EE7B7" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 4h6a3 3 0 0 1 3 3v13a2 2 0 0 0-2-2H4z"></path><path d="M20 4h-6a3 3 0 0 0-3 3v13a2 2 0 0 1 2-2h7z"></path></svg></span>
                    <div style="display: flex; flex-direction: column; gap: 4px;">
                        <span style="font-size: 15px; line-height: 1.4; font-style: italic;" x-text="'“' + question.note_text + '”'"></span>
                        <span x-show="question.note_citation" style="font-size: 12px; font-weight: 700; color: var(--np-emerald-light-2);" x-text="question.note_citation"></span>
                    </div>
                </div>
            </template>

            <div style="display: flex; flex-direction: column; gap: 12px;">
                <template x-for="(option, oi) in question.options" :key="oi">
                    <button type="button" @click="pick(oi)" :aria-pressed="selected === oi" class="noor-glass"
                            :style="'display: block; width: 100%; box-sizing: border-box; min-height: 56px; height: auto; margin: 0; border-radius: 18px; color: #fff; font-size: 16px; font-weight: 700; line-height: 1.35; text-align: left; white-space: normal; overflow-wrap: anywhere; padding: 15px 18px; cursor: pointer; position: relative; flex-shrink: 0;' + optionExtraStyle(oi)">
                        <span x-show="selected === oi && !checked" style="position: absolute; inset: -2px; border-radius: 18px; border: 3px solid #FFC857; box-shadow: 0 0 22px rgba(255,200,87,0.45); pointer-events: none;"></span>
                        <span x-show="checked && oi === question.correct_index" style="position: absolute; inset: -2px; border-radius: 18px; border: 3px solid #34D399; box-shadow: 0 0 22px rgba(52,211,153,0.45); pointer-events: none;"></span>
                        <span x-show="checked && selected === oi && oi !== question.correct_index" style="position: absolute; inset: -2px; border-radius: 18px; border: 3px solid #FF6B8B; box-shadow: 0 0 22px rgba(255,107,139,0.45); pointer-events: none;"></span>
                        <span x-text="option"></span>
                    </button>
                </template>
            </div>

            <template x-if="checked">
                <div :style="'border-radius: 18px; padding: 14px 16px; font-size: 14px; line-height: 1.5; ' + (correct ? 'background: rgba(52,211,153,0.12); color: #D1FAE5;' : 'background: rgba(255,107,139,0.12); color: #FFD9E0;')">
                    <span x-text="(correct ? t('Correct!') : t('Not quite.')) + ' '"></span><span x-text="explanation"></span>
                </div>
            </template>

            <div style="flex-grow: 1;"></div>

            <p x-show="error" x-cloak role="alert" style="margin: 0; border-radius: 16px; padding: 12px 14px; font-size: 14px; background: rgba(255,107,139,0.12); color: #FFD9E0;" x-text="error"></p>

            <button type="button" @click="checked ? next() : checkAnswer()" :disabled="selected === null || submitting" class="noor-gold-btn" style="height: 58px; border-radius: 20px;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#1A1033" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5L20 7"></path></svg>
                <span x-text="checked ? (isLast ? t('See results') : t('Continue')) : t('Check answer')"></span>
            </button>
        </div>
    </template>
</div>
@endsection

@section('scripts')
<script>
    function quizPage(lessonId) {
        return {
            lesson: null,
            questions: [],
            pathId: null,
            eyebrow: '',
            loading: true,
            finished: false,
            index: 0,
            selected: null,
            checked: false,
            correct: null,
            explanation: '',
            submitting: false,
            error: '',
            recordedAnswers: [],
            startedAt: Date.now(),

            get question() { return this.questions[this.index] || null; },
            get isLast() { return this.index === this.questions.length - 1; },

            async load() {
                try {
                    const res = await apiFetch('/api/v1/lessons/' + lessonId);
                    this.lesson = res.data;
                    this.questions = this.lesson.quiz ? this.lesson.quiz.questions : [];
                    this.pathId = this.lesson.level.path.id;
                    this.eyebrow = t('Level :number', { number: this.lesson.position_in_path ?? '' }) + ' · ' + this.lesson.title + ' · ' + t(':current of :total', { current: 1, total: this.questions.length });
                } finally {
                    this.loading = false;
                }
            },

            pick(oi) {
                if (this.checked) return;
                this.selected = oi;
            },

            optionExtraStyle(oi) {
                return '';
            },

            async checkAnswer() {
                if (this.selected === null) return;
                this.submitting = true;
                this.error = '';
                try {
                    const res = await apiFetch('/api/v1/questions/' + this.question.id + '/check', {
                        method: 'POST',
                        body: JSON.stringify({ selected_index: this.selected }),
                    });
                    this.checked = true;
                    this.correct = res.correct;
                    this.explanation = res.explanation || '';
                    this.question.correct_index = res.correct_index;
                    this.recordedAnswers.push({ question_id: this.question.id, selected_index: this.selected });

                } catch (e) {
                    this.error = noorErrorMessage(e);
                } finally {
                    this.submitting = false;
                }
            },

            async next() {
                if (this.isLast) {
                    await this.finishQuiz();
                    return;
                }
                this.index += 1;
                this.selected = null;
                this.checked = false;
                this.correct = null;
                this.explanation = '';
                this.eyebrow = t('Level :number', { number: this.lesson.position_in_path ?? '' }) + ' · ' + this.lesson.title + ' · ' + t(':current of :total', { current: this.index + 1, total: this.questions.length });
            },

            async finishQuiz() {
                this.submitting = true;
                this.error = '';
                try {
                    const result = await apiFetch('/api/v1/lessons/' + lessonId + '/quiz/submit', {
                        method: 'POST',
                        body: JSON.stringify({ answers: this.recordedAnswers }),
                    });
                    result.elapsed_seconds = Math.round((Date.now() - this.startedAt) / 1000);
                    sessionStorage.setItem('noor_quiz_result_' + lessonId, JSON.stringify(result));
                    window.location.href = noorUrl('/lessons/' + lessonId + '/complete');
                } catch (e) {
                    this.error = noorErrorMessage(e);
                } finally {
                    this.submitting = false;
                }
            },
        };
    }
</script>
@endsection
