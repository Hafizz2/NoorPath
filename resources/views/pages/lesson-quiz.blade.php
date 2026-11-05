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
                <img loading="lazy" decoding="async" :src="question.image_url" alt="" class="noor-photo" style="max-height: 220px;" @click="noorZoom(question.image_url)">
            </template>

            {{-- "Listen and choose": a recording to hear before answering. --}}
            <template x-if="question.audio_url">
                <div class="noor-audio" x-data="noorAudio()" style="padding: 10px 14px;">
                    @include('partials.noor-audio-element', ['src' => 'question.audio_url'])
                    <button type="button" class="noor-audio-btn" style="width: 44px; height: 44px;" @click="toggle()" :aria-label="playing ? t('Pause') : t('Play')">
                        <span x-show="!playing" style="display: flex; margin-left: 2px;"><x-app-icon name="play" :size="18" /></span>
                        <span x-show="playing" style="display: flex;"><x-app-icon name="pause" :size="18" /></span>
                    </button>
                    <span style="flex-grow: 1; font-weight: 700; font-size: 14px;" x-text="failed ? t('This recording needs an internet connection.') : t('Listen first, then answer')"></span>
                    <button type="button" class="noor-rate-btn" @click="cycleRate()" :aria-label="t('Speed')" x-text="rate + '×'"></button>
                </div>
            </template>

            {{-- Multiple choice and true/false --}}
            <template x-if="['choice', 'true_false'].includes(question.type || 'choice')">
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
            </template>

            {{-- Pick the picture --}}
            <template x-if="question.type === 'image_choice'">
                <div class="noor-pic-grid">
                    <template x-for="(src, oi) in question.option_images" :key="oi">
                        <button type="button" @click="pick(oi)" :aria-pressed="selected === oi" class="noor-pic" :class="optionClass(oi)"
                            :aria-label="question.options[oi] || t('Picture :number', { number: oi + 1 })">
                            <img :src="src" alt="" loading="lazy" decoding="async">
                            <span x-show="question.options[oi]" x-text="question.options[oi]"></span>
                        </button>
                    </template>
                </div>
            </template>

            {{-- Put in order: tap items from the pool to build the answer; tap one again to take it back. --}}
            <template x-if="question.type === 'order'">
                <div style="display: flex; flex-direction: column; gap: 14px;">
                    <span style="font-size: 13px; font-weight: 700; color: var(--np-text-muted);">{{ __('Tap the items in the right order') }}</span>
                    <div style="display: flex; flex-direction: column; gap: 8px; min-height: 56px; padding: 8px; border-radius: 16px; border: 2px dashed var(--np-border);">
                        <template x-for="(oi, pos) in arranged" :key="'a' + oi">
                            <button type="button" class="noor-option" :class="checked ? (oi === pos ? 'correct' : 'wrong') : 'selected'" @click="unplace(pos)" :disabled="checked">
                                <span class="noor-option-letter" x-text="pos + 1"></span>
                                <span style="flex-grow: 1;" x-text="question.options[oi]"></span>
                            </button>
                        </template>
                        <span x-show="!arranged.length" style="margin: auto; font-size: 14px; color: var(--np-text-muted);">{{ __('Your order appears here') }}</span>
                    </div>
                    <div style="display: flex; flex-wrap: wrap; gap: 8px;">
                        <template x-for="oi in pool" :key="'p' + oi">
                            <button type="button" class="noor-chip-btn" @click="place(oi)" x-text="question.options[oi]"></button>
                        </template>
                    </div>
                    <p x-show="checked && !correct" style="margin: 0; font-size: 14px; line-height: 1.5; color: var(--np-text-muted);">
                        <b style="color: var(--np-text);">{{ __('Correct order:') }}</b> <span x-text="question.options.join(' → ')"></span>
                    </p>
                </div>
            </template>

            {{-- Match pairs: tap a word on the left, then its match on the right. --}}
            <template x-if="question.type === 'match'">
                <div style="display: flex; flex-direction: column; gap: 12px;">
                    <span style="font-size: 13px; font-weight: 700; color: var(--np-text-muted);">{{ __('Tap a word, then its match') }}</span>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                        <div style="display: flex; flex-direction: column; gap: 8px;">
                            <template x-for="(pair, li) in question.options" :key="'l' + li">
                                <button type="button" class="noor-match" :class="matchClass(li, matches[li])" @click="tapLeft(li)" :disabled="checked">
                                    <span class="noor-match-num" x-text="li + 1"></span><span x-text="pair[0]"></span>
                                </button>
                            </template>
                        </div>
                        <div style="display: flex; flex-direction: column; gap: 8px;">
                            <template x-for="ri in rightOrder" :key="'r' + ri">
                                <button type="button" class="noor-match" :class="matchClass(matches.indexOf(ri), ri)" @click="tapRight(ri)" :disabled="checked">
                                    <span class="noor-match-num" x-show="matches.indexOf(ri) !== -1" x-text="matches.indexOf(ri) + 1"></span><span x-text="question.options[ri][1]"></span>
                                </button>
                            </template>
                        </div>
                    </div>
                    <p x-show="checked && !correct" style="margin: 0; font-size: 14px; line-height: 1.5; color: var(--np-text-muted);" x-text="question.options.map(p => p[0] + ' = ' + p[1]).join(' · ')"></p>
                </div>
            </template>

            <div style="flex-grow: 1;"></div>

            <p x-show="error" x-cloak role="alert" style="margin: 0; border-radius: 12px; padding: 12px 14px; font-size: 14px; background: var(--np-danger-soft); color: var(--np-danger);" x-text="error"></p>

            <button type="button" x-show="!checked" @click="checkAnswer()" :disabled="!canCheck || submitting" class="noor-btn-primary">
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
    /** Mirrors Question::isCorrect on the server, so quizzes can be checked offline. */
    function noorQuizCorrect(question, answer) {
        if (question.type === 'order' || question.type === 'match') {
            return Array.isArray(answer) && answer.length === question.options.length && answer.every((value, i) => value === i);
        }
        return answer === question.correct_index;
    }

    /** 0…count-1 in random order — never already solved, when that's possible. */
    function noorShuffle(count) {
        const list = Array.from({ length: count }, (_, i) => i);
        if (count < 2) return list;
        do {
            for (let i = list.length - 1; i > 0; i--) {
                const j = Math.floor(Math.random() * (i + 1));
                [list[i], list[j]] = [list[j], list[i]];
            }
        } while (list.every((value, i) => value === i));
        return list;
    }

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
            arranged: [],    // order: original positions, in the order tapped
            pool: [],        // order: positions not placed yet (shuffled)
            rightOrder: [],  // match: right-hand words, shuffled
            matches: [],     // match: matches[left] = right position (or null)
            activeLeft: null,
            checked: false,
            correct: null,
            explanation: '',
            submitting: false,
            error: '',
            recordedAnswers: [],
            startedAt: Date.now(),

            get question() { return this.questions[this.index] || null; },
            get isLast() { return this.index === this.questions.length - 1; },
            get canCheck() {
                const type = this.question?.type;
                if (type === 'order') return this.pool.length === 0 && this.arranged.length > 0;
                if (type === 'match') return this.matches.length > 0 && this.matches.every(m => m !== null);
                return this.selected !== null;
            },
            /** What gets graded: a position, or for order/match a list of positions (see Question::isCorrect). */
            get answer() {
                const type = this.question?.type;
                if (type === 'order') return [...this.arranged];
                if (type === 'match') return [...this.matches];
                return this.selected;
            },

            async load() {
                try {
                    const res = await apiFetch('/api/v1/lessons/' + lessonId);
                    this.lesson = res.data;
                    this.questions = this.lesson.quiz ? this.lesson.quiz.questions : [];
                    this.pathId = this.lesson.level.path.id;
                    this.eyebrow = t('Level :number', { number: this.lesson.position_in_path ?? '' }) + ' · ' + this.lesson.title + ' · ' + t(':current of :total', { current: 1, total: this.questions.length });
                    this.setUpQuestion();
                } finally {
                    this.loading = false;
                }
            },

            /** Fresh state for the current question; ordering and matching start shuffled. */
            setUpQuestion() {
                const count = this.question?.options?.length || 0;
                this.selected = null;
                this.arranged = [];
                this.activeLeft = null;
                this.pool = this.question?.type === 'order' ? noorShuffle(count) : [];
                this.rightOrder = this.question?.type === 'match' ? noorShuffle(count) : [];
                this.matches = this.question?.type === 'match' ? Array(count).fill(null) : [];
            },

            pick(oi) {
                if (this.checked) return;
                this.selected = oi;
            },

            place(oi) {
                if (this.checked) return;
                this.pool = this.pool.filter(p => p !== oi);
                this.arranged.push(oi);
            },
            unplace(pos) {
                if (this.checked) return;
                this.pool.push(...this.arranged.splice(pos, 1));
            },

            tapLeft(li) {
                if (this.checked) return;
                this.matches[li] = null; // tapping a matched word un-matches it
                this.activeLeft = li;
            },
            tapRight(ri) {
                if (this.checked) return;
                const owner = this.matches.indexOf(ri);
                if (this.activeLeft === null) {
                    if (owner !== -1) this.matches[owner] = null;
                    return;
                }
                if (owner !== -1) this.matches[owner] = null;
                this.matches[this.activeLeft] = ri;
                const next = this.matches.indexOf(null);
                this.activeLeft = next === -1 ? null : next;
            },
            matchClass(li, ri) {
                if (li === -1 || ri === null || ri === undefined) return this.activeLeft !== null && this.activeLeft === li ? 'selected' : '';
                if (this.checked) return li === ri ? 'correct' : 'wrong';
                return this.activeLeft === li ? 'selected' : 'paired';
            },

            optionClass(oi) {
                if (!this.checked) return this.selected === oi ? 'selected' : '';
                if (oi === this.question.correct_index) return 'correct';
                return this.selected === oi ? 'wrong' : 'muted';
            },

            // Checked on the phone (the lesson carries the answers), so it is instant and works offline.
            checkAnswer() {
                if (!this.canCheck) return;
                this.checked = true;
                this.correct = noorQuizCorrect(this.question, this.answer);
                this.explanation = this.question.explanation || '';
                this.recordedAnswers.push({ question_id: this.question.id, answer: this.answer });
            },

            /** The same grading the server does, for when the result has to wait for a connection. */
            gradeLocally() {
                const total = this.questions.reduce((sum, q) => sum + (q.points || 0), 0);
                const earned = this.recordedAnswers.reduce((sum, a) => {
                    const q = this.questions.find(q => q.id === a.question_id);
                    return sum + (q && noorQuizCorrect(q, a.answer ?? a.selected_index) ? (q.points || 0) : 0);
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
                this.setUpQuestion();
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
                            gems_total: {{ auth()->user()?->gems_total ?? 0 }}, streak_days: {{ auth()->user()?->currentStreak() ?? 0 }},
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
