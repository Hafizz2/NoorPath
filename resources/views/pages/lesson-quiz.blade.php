@extends('layouts.noor-immersive')

@section('title', __('Quiz').' · Rihla')

@section('content')
<div x-data="quizPage({{ $lessonId }})" x-init="load()" style="position: relative; min-height: 100vh; box-sizing: border-box; padding: 20px 20px 24px; display: flex; flex-direction: column; gap: 16px;">

    <template x-if="loading">
        <div style="display: flex; flex-direction: column; gap: 16px; padding-top: 8px;">
            <div style="height: 44px; border-radius: 16px; background: var(--np-surface-2);" class="animate-pulse"></div>
            <div style="height: 150px; border-radius: 16px; background: var(--np-surface-2);" class="animate-pulse"></div>
        </div>
    </template>

    <template x-if="!loading && !finished && question">
        <div x-cloak style="display: flex; flex-direction: column; gap: 16px; flex-grow: 1;">
            <section class="noor-hero-panel" style="gap: 14px;">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <a :href="noorUrl('/paths/' + pathId)" aria-label="{{ __('Close lesson') }}" class="noor-hero-btn"><x-app-icon name="x" :size="20" /></a>
                    <div style="flex-grow: 1; display: flex; gap: 5px;">
                        <template x-for="(q, qi) in questions" :key="q.id">
                            <span :style="'flex: 1 1 0; height: 5px; border-radius: 999px; background: ' + (qi < index || (qi === index && checked) ? 'var(--np-hero-accent)' : 'rgba(255,255,255,0.18)')"></span>
                        </template>
                    </div>
                    <span style="font-size: 13px; font-weight: 700; color: var(--np-on-hero-muted); white-space: nowrap;" x-text="t(':current of :total', { current: index + 1, total: questions.length })"></span>
                </div>
                <span class="noor-eyebrow" x-text="eyebrow"></span>
                <h1 class="noor-display" style="margin: 0; font-size: clamp(23px, 6.5vw, 28px); line-height: 1.2; overflow-wrap: anywhere;" x-text="question.question"></h1>
            </section>

            <template x-if="question.note_text">
                <div class="noor-card" style="border-radius: 16px; padding: 14px 16px; display: flex; gap: 12px; align-items: flex-start;">
                    <span style="display: flex; padding-top: 2px; color: var(--np-accent);"><x-app-icon name="book-open" :size="20" /></span>
                    <div style="display: flex; flex-direction: column; gap: 4px;">
                        <span class="noor-display" style="font-size: 16px; line-height: 1.45; font-style: italic; font-weight: 500;" x-text="'“' + question.note_text + '”'"></span>
                        <span x-show="question.note_citation" style="font-size: 13px; font-weight: 700; color: var(--np-primary-text);" x-text="question.note_citation"></span>
                    </div>
                </div>
            </template>

            <template x-if="question.image_url">
                <div class="noor-card" style="border-radius: 16px; overflow: hidden; height: 150px;">
                    <img loading="lazy" decoding="async" :src="question.image_url" alt="" style="width: 100%; height: 150px; object-fit: cover; display: block;">
                </div>
            </template>

            <div style="display: flex; flex-direction: column; gap: 10px;">
                <template x-for="(option, oi) in question.options" :key="oi">
                    <button type="button" @click="pick(oi)" :aria-pressed="selected === oi" class="noor-option" :class="optionClass(oi)">
                        <span class="noor-option-letter" x-text="'ABCDEFGH'[oi]"></span>
                        <span style="flex-grow: 1;" x-text="option"></span>
                        <span class="noor-option-mark">
                            <template x-if="checked && oi === question.correct_index"><x-app-icon name="check" :size="14" /></template>
                            <template x-if="checked && selected === oi && oi !== question.correct_index"><x-app-icon name="x" :size="14" /></template>
                            <template x-if="!checked && selected === oi"><x-app-icon name="check" :size="14" /></template>
                        </span>
                    </button>
                </template>
            </div>

            <div style="flex-grow: 1;"></div>

            <p x-show="error" x-cloak role="alert" style="margin: 0; border-radius: 12px; padding: 12px 14px; font-size: 14px; background: var(--np-danger-soft); color: var(--np-danger);" x-text="error"></p>

            <button type="button" x-show="!checked" @click="checkAnswer()" :disabled="selected === null || submitting" class="noor-btn-primary">
                <span x-text="t('Check answer')"></span>
            </button>

            {{-- Correct / Not quite: a sheet from the bottom with the explanation. --}}
            <template x-if="checked">
                <div class="noor-quiz-sheet" :class="correct ? 'correct' : 'wrong'" role="status">
                    <div style="display: flex; gap: 12px; align-items: flex-start;">
                        <span class="noor-quiz-sheet-icon"><span x-show="correct" style="display: flex;"><x-app-icon name="check" :size="18" /></span><span x-show="!correct" style="display: flex;"><x-app-icon name="x" :size="18" /></span></span>
                        <div style="display: flex; flex-direction: column; gap: 4px; min-width: 0;">
                            <span class="noor-display" style="font-size: 21px;" x-text="correct ? t('Correct!') : t('Not quite.')"></span>
                            <span x-show="explanation" style="font-size: 14.5px; line-height: 1.5; color: var(--np-text-muted);" x-text="explanation"></span>
                        </div>
                    </div>
                    <button type="button" @click="next()" :disabled="submitting" :aria-busy="submitting" class="noor-btn-primary">
                        <span x-show="submitting" class="noor-spinner" aria-hidden="true"></span>
                        <span x-text="isLast ? t('See results') : t('Continue')"></span>
                    </button>
                </div>
            </template>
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

            optionClass(oi) {
                if (!this.checked) return this.selected === oi ? 'selected' : '';
                if (oi === this.question.correct_index) return 'correct';
                return this.selected === oi ? 'wrong' : 'muted';
            },

            // Checked on the phone (the lesson carries the answers), so it is instant and works offline.
            checkAnswer() {
                if (this.selected === null) return;
                this.checked = true;
                this.correct = this.selected === this.question.correct_index;
                this.explanation = this.question.explanation || '';
                this.recordedAnswers.push({ question_id: this.question.id, selected_index: this.selected });
            },

            /** The same grading the server does, for when the result has to wait for a connection. */
            gradeLocally() {
                const total = this.questions.reduce((sum, q) => sum + (q.points || 0), 0);
                const earned = this.recordedAnswers.reduce((sum, a) => {
                    const q = this.questions.find(q => q.id === a.question_id);
                    return sum + (q && a.selected_index === q.correct_index ? (q.points || 0) : 0);
                }, 0);
                const scorePercent = total > 0 ? Math.round((earned / total) * 100) : 0;
                return { scorePercent, passed: scorePercent >= (this.lesson.quiz.pass_percent ?? 70) };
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
                    const local = this.gradeLocally();
                    const result = await apiFetch('/api/v1/lessons/' + lessonId + '/quiz/submit', {
                        method: 'POST',
                        // passed_offline only matters while it waits in the outbox (the journey map shows the level as done).
                        body: JSON.stringify({ answers: this.recordedAnswers, passed_offline: local.passed }),
                        offline: () => ({
                            score_percent: local.scorePercent, passed: local.passed, points_awarded: 0, gems_awarded: 0,
                            gems_total: {{ auth()->user()?->gems_total ?? 0 }}, streak_days: {{ auth()->user()?->current_streak_days ?? 0 }},
                            offline: true,
                        }),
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
