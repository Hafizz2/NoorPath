import { router, useLocalSearchParams } from 'expo-router';
import { useEffect, useRef, useState } from 'react';
import { Animated, Pressable, ScrollView, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

import { OptionButton } from '@/components/ArticleBlocks';
import { StaticBottomNav } from '@/components/BottomNav';
import { Icon } from '@/components/Icon';
import { AudioPlayer, Picture } from '@/components/media';
import { Display, Eyebrow, HERO_OVERLAP, HeroButton, HeroPanel, NAV_SPACE, NoorCard, PrimaryButton, useCardShadow } from '@/components/noor';
import { Text } from '@/components/ui';
import { getLesson } from '@/content/repo';
import type { Lesson, Question } from '@/content/types';
import { useT } from '@/i18n';
import { submitQuiz } from '@/learner/actions';
import { getProgress, type ProgressRow } from '@/learner/local';
import { grade, isCorrect, shuffledPositions, type Answer } from '@/learner/quiz';
import { useData } from '@/lib/useData';
import { useTheme } from '@/theme/theme';

/**
 * The lesson quiz (web: pages/lesson-quiz), one question at a time, checked on the phone.
 * ?review=1: the quiz they already took, with the answers they picked — read only.
 */
export default function QuizScreen() {
  const t = useT();
  const { id, review } = useLocalSearchParams<{ id: string; review?: string }>();
  const [retake, setRetake] = useState(false);
  const data = useData(async () => ({ lesson: await getLesson(Number(id)), progress: (await getProgress()).get(Number(id)) ?? null }), [id]);
  const lesson = data?.lesson;

  if (data === undefined) return <View className="flex-1 bg-np-bg" />;
  const questions = lesson?.quiz?.questions ?? [];
  if (!lesson || !questions.length) {
    return (
      <View className="flex-1 items-center justify-center gap-4 bg-np-bg p-6">
        <Text weight="bold">{t('This lesson has no quiz.')}</Text>
        <PrimaryButton title={t('Back')} onPress={() => router.back()} style={{ alignSelf: 'stretch' }} />
      </View>
    );
  }
  if (review && !retake && data.progress?.quiz_answers) {
    return <QuizReview lesson={lesson} questions={questions} progress={data.progress} onRetake={() => setRetake(true)} />;
  }
  return <Quiz lesson={lesson} questions={questions} />;
}

/** The quiz as they answered it: what they picked, what was right, and why. */
function QuizReview({ lesson, questions, progress, onRetake }: { lesson: Lesson; questions: Question[]; progress: ProgressRow; onRetake: () => void }) {
  const t = useT();
  const { c } = useTheme();
  const answers = JSON.parse(progress.quiz_answers ?? '{}') as Record<string, Answer>;
  const right = questions.filter((q) => isCorrect(q, answers[q.id] ?? null)).length;

  return (
    <View className="flex-1 bg-np-bg">
      <ScrollView contentContainerStyle={{ paddingBottom: NAV_SPACE + 20 }}>
        <HeroPanel style={{ gap: 12 }}>
          <View className="flex-row items-center gap-3">
            <HeroButton icon="chevron-left" iconSize={20} label={t('Back')} onPress={() => (router.canGoBack() ? router.back() : router.replace(`/lesson/${lesson.id}`))} />
            <Eyebrow onHero>{t('Quiz review')}</Eyebrow>
          </View>
          <Display size={25} className="text-np-on-hero">{lesson.title}</Display>
          <View className="flex-row items-center gap-2">
            <Icon name={progress.quiz_passed ? 'check-circle' : 'target'} size={18} color={c.heroAccent} />
            <Text weight="bold" className="text-[14px] text-np-hero-accent">
              {t(':right of :total correct', { right, total: questions.length })}
              {progress.quiz_score_percent !== null ? ` · ${progress.quiz_score_percent}%` : ''}
            </Text>
          </View>
        </HeroPanel>

        <View className="gap-4 px-5" style={{ marginTop: -HERO_OVERLAP + 2 }}>
          {questions.map((q, qi) => {
            const answer = answers[q.id] ?? null;
            const ok = isCorrect(q, answer);
            return (
              <NoorCard key={q.id} style={{ padding: 16, gap: 12 }}>
                <View className="flex-row items-start gap-3">
                  <View className="h-8 w-8 items-center justify-center rounded-full" style={{ backgroundColor: ok ? c.successSoft : c.dangerSoft }}>
                    <Icon name={ok ? 'check' : 'x'} size={16} color={ok ? c.success : c.danger} />
                  </View>
                  <View className="min-w-0 flex-1 gap-1">
                    <Text weight="bold" className="text-[12px] uppercase tracking-wider text-np-text-muted">{t(':current of :total', { current: qi + 1, total: questions.length })}</Text>
                    <Text weight="extra" className="text-[16px] leading-[22px]">{q.question}</Text>
                  </View>
                </View>
                {q.image_url ? <Picture src={q.image_url} height={160} fit="contain" /> : null}
                <ReviewAnswer question={q} answer={answer} />
                {answer === null || (Array.isArray(answer) && !answer.length) ? <Text className="text-[13px] text-np-text-muted">{t('Not answered')}</Text> : null}
                {q.explanation ? (
                  <View className="rounded-xl bg-np-surface-2 p-3">
                    <Text className="text-[14px] leading-[21px] text-np-text-muted">{q.explanation}</Text>
                  </View>
                ) : null}
              </NoorCard>
            );
          })}
          <Pressable onPress={onRetake} accessibilityRole="button" className="h-12 flex-row items-center justify-center gap-2 rounded-2xl border border-np-border bg-np-surface">
            <Icon name="rotate-ccw" size={17} color={c.primaryText} />
            <Text weight="bold" className="text-[14px] text-np-primary-text">{t('Take the quiz again')}</Text>
          </Pressable>
        </View>
      </ScrollView>
      <StaticBottomNav active="journey" />
    </View>
  );
}

/** One answer as they gave it, marked right or wrong (and the right one shown). */
function ReviewAnswer({ question: q, answer }: { question: Question; answer: Answer }) {
  const t = useT();
  if (q.type === 'image_choice') {
    return <PictureChoice question={q} selected={typeof answer === 'number' ? answer : null} checked onPick={() => undefined} />;
  }
  if (q.type === 'order') {
    const given = Array.isArray(answer) ? answer : [];
    return (
      <View className="gap-2">
        {given.map((oi, pos) => (
          <OptionButton key={pos} letter={String(pos + 1)} label={String(q.options[oi])} state={oi === pos ? 'correct' : 'wrong'} disabled onPress={() => undefined} />
        ))}
        {!isCorrect(q, answer) ? (
          <Text className="text-[14px] leading-[21px] text-np-text-muted">
            <Text weight="bold" className="text-np-text">{t('Correct order:')}</Text> {q.options.join(' → ')}
          </Text>
        ) : null}
      </View>
    );
  }
  if (q.type === 'match') {
    const given = Array.isArray(answer) ? answer : [];
    const pairs = q.options as [string, string][];
    return (
      <View className="gap-2">
        {pairs.map((pair, li) => (
          <MatchButton
            key={li}
            number={li + 1}
            label={`${pair[0]}  →  ${given[li] !== undefined && pairs[given[li]] ? pairs[given[li]][1] : '—'}`}
            tone={given[li] === li ? 'correct' : 'wrong'}
            disabled
            onPress={() => undefined}
          />
        ))}
        {!isCorrect(q, answer) ? <Text className="text-[14px] leading-[21px] text-np-text-muted">{pairs.map((p) => `${p[0]} = ${p[1]}`).join(' · ')}</Text> : null}
      </View>
    );
  }
  const options = q.options?.length ? q.options : [t('True'), t('False')];
  return (
    <View className="gap-2">
      {options.map((option, oi) => (
        <OptionButton
          key={oi}
          letter={'ABCDEFGH'[oi]}
          label={String(option)}
          state={oi === Number(q.correct_index) ? 'correct' : answer === oi ? 'wrong' : 'muted'}
          disabled
          onPress={() => undefined}
        />
      ))}
    </View>
  );
}

function Quiz({ lesson, questions }: { lesson: Lesson; questions: Question[] }) {
  const t = useT();
  const { c } = useTheme();
  const insets = useSafeAreaInsets();
  const startedAt = useRef(Date.now()).current;

  const [index, setIndex] = useState(0);
  const question = questions[index];
  const isLast = index === questions.length - 1;

  // Per-question state (as the web's setUpQuestion()).
  const [selected, setSelected] = useState<number | null>(null);
  const [arranged, setArranged] = useState<number[]>([]);
  const [pool, setPool] = useState<number[]>([]);
  const [rightOrder, setRightOrder] = useState<number[]>([]);
  const [matches, setMatches] = useState<(number | null)[]>([]);
  const [activeLeft, setActiveLeft] = useState<number | null>(null);
  const [checked, setChecked] = useState(false);
  const [correct, setCorrect] = useState(false);
  const [answers, setAnswers] = useState<Record<number, Answer>>({});
  const [busy, setBusy] = useState(false);

  // Reset in the same update that shows the question, so the last answer's
  // colours never flash on the new one.
  const setUp = (q: typeof question) => {
    const count = q.options?.length ?? 0;
    setSelected(null);
    setArranged([]);
    setActiveLeft(q.type === 'match' ? 0 : null);
    setPool(q.type === 'order' ? shuffledPositions(count) : []);
    setRightOrder(q.type === 'match' ? shuffledPositions(count) : []);
    setMatches(q.type === 'match' ? Array(count).fill(null) : []);
    setCorrect(false);
    setChecked(false);
  };
  useEffect(() => setUp(questions[0]), []); // eslint-disable-line react-hooks/exhaustive-deps

  const answer: Answer = question.type === 'order' ? arranged : question.type === 'match' ? (matches as number[]) : selected;
  const canCheck = question.type === 'order' ? pool.length === 0 && arranged.length > 0 : question.type === 'match' ? matches.length > 0 && matches.every((m) => m !== null) : selected !== null;

  const check = () => {
    if (!canCheck) return;
    setChecked(true);
    setCorrect(isCorrect(question, answer));
    setAnswers((all) => ({ ...all, [question.id]: Array.isArray(answer) ? [...answer] : answer }));
  };

  const next = async () => {
    if (!isLast) {
      setUp(questions[index + 1]);
      return setIndex(index + 1);
    }
    setBusy(true);
    const before = (await getProgress()).get(lesson.id);
    const result = grade(lesson, answers);
    await submitQuiz(lesson.id, answers);
    const firstPass = result.passed && !before?.quiz_passed;
    router.replace({
      pathname: '/complete/[id]',
      params: {
        id: String(lesson.id),
        quiz: '1',
        passed: result.passed ? '1' : '0',
        score: String(result.scorePercent),
        points: String(firstPass ? result.earnedPoints : 0),
        gems: String(firstPass ? Math.max(1, Math.floor(result.earnedPoints / 2)) : 0),
        seconds: String(Math.round((Date.now() - startedAt) / 1000)),
      },
    });
  };

  const optionState = (oi: number) => (!checked ? (selected === oi ? 'selected' : 'idle') : oi === Number(question.correct_index) ? 'correct' : selected === oi ? 'wrong' : 'muted');

  const tapRight = (ri: number) => {
    if (checked) return;
    const next = [...matches];
    const owner = next.indexOf(ri);
    if (owner !== -1) next[owner] = null;
    if (activeLeft !== null) {
      next[activeLeft] = ri;
      const empty = next.indexOf(null);
      setActiveLeft(empty === -1 ? null : empty);
    }
    setMatches(next);
  };
  const matchTone = (li: number, ri: number | null) => {
    if (li === -1 || ri === null || ri === undefined) return activeLeft !== null && activeLeft === li ? 'selected' : 'idle';
    if (checked) return li === ri ? 'correct' : 'wrong';
    return activeLeft === li ? 'selected' : 'paired';
  };

  return (
    <View className="flex-1 bg-np-bg">
      <ScrollView contentContainerStyle={{ paddingBottom: checked ? 260 : 120 }} keyboardShouldPersistTaps="handled">
        <HeroPanel style={{ gap: 14 }}>
          <View className="flex-row items-center gap-3">
            <HeroButton icon="x" iconSize={20} label={t('Close lesson')} onPress={() => router.back()} />
            <View className="flex-1 flex-row gap-[5px]">
              {questions.map((q, qi) => (
                <View key={q.id} className="h-[5px] flex-1 rounded-full" style={{ backgroundColor: qi < index || (qi === index && checked) ? c.heroAccent : 'rgba(255,255,255,0.18)' }} />
              ))}
            </View>
            <Text weight="bold" className="text-[13px] text-white/70">{t(':current of :total', { current: index + 1, total: questions.length })}</Text>
          </View>
          <Eyebrow onHero>{`${t('Level :number', { number: lesson.position_in_path ?? '' })} · ${lesson.title}`}</Eyebrow>
          <Display size={25} className="text-np-on-hero">{question.question}</Display>
        </HeroPanel>

        <View className="gap-4 px-5" style={{ marginTop: -HERO_OVERLAP + 2 }}>
          {question.note_text ? (
            <NoorCard style={{ padding: 14, paddingHorizontal: 16, flexDirection: 'row', gap: 12 }}>
              <View className="pt-0.5"><Icon name="book-open" size={20} color={c.accent} /></View>
              <View className="flex-1 gap-1">
                <Text weight="display" style={{ fontSize: 16, lineHeight: 23, fontStyle: 'italic' }}>{`“${question.note_text}”`}</Text>
                {question.note_citation ? <Text weight="bold" className="text-[13px] text-np-primary-text">{question.note_citation}</Text> : null}
              </View>
            </NoorCard>
          ) : null}

          {question.image_url ? <Picture src={question.image_url} height={220} fit="contain" /> : null}
          {question.audio_url ? <AudioPlayer src={question.audio_url} title={t('Listen first, then answer')} /> : null}

          {question.type === 'choice' || question.type === 'true_false' ? (
            <View className="gap-2.5">
              {(question.options?.length ? question.options : [t('True'), t('False')]).map((option, oi) => (
                <OptionButton key={oi} letter={'ABCDEFGH'[oi]} label={String(option)} state={optionState(oi)} disabled={checked} onPress={() => setSelected(oi)} />
              ))}
            </View>
          ) : null}

          {question.type === 'image_choice' ? <PictureChoice question={question} selected={selected} checked={checked} onPick={setSelected} /> : null}

          {question.type === 'order' ? (
            <View className="gap-3.5">
              <Text weight="bold" className="text-[13px] text-np-text-muted">{t('Tap the items in the right order')}</Text>
              <View className="min-h-[56px] gap-2 rounded-2xl p-2" style={{ borderWidth: 2, borderStyle: 'dashed', borderColor: c.border }}>
                {arranged.map((oi, pos) => (
                  <OptionButton
                    key={`a${oi}`}
                    letter={String(pos + 1)}
                    label={String(question.options[oi])}
                    state={checked ? (oi === pos ? 'correct' : 'wrong') : 'selected'}
                    disabled={checked}
                    onPress={() => {
                      setArranged(arranged.filter((_, p) => p !== pos));
                      setPool([...pool, oi]);
                    }}
                  />
                ))}
                {!arranged.length ? <Text className="m-auto text-[14px] text-np-text-muted">{t('Your order appears here')}</Text> : null}
              </View>
              <View className="flex-row flex-wrap gap-2">
                {pool.map((oi) => (
                  <Pressable
                    key={`p${oi}`}
                    onPress={() => {
                      setPool(pool.filter((p) => p !== oi));
                      setArranged([...arranged, oi]);
                    }}
                    accessibilityRole="button"
                    className="min-h-[44px] justify-center rounded-xl border border-np-border bg-np-surface px-4 py-2"
                    style={{ borderBottomWidth: 3 }}
                  >
                    <Text weight="bold" className="text-[15px]">{String(question.options[oi])}</Text>
                  </Pressable>
                ))}
              </View>
              {checked && !correct ? (
                <Text className="text-[14px] leading-[21px] text-np-text-muted">
                  <Text weight="bold" className="text-np-text">{t('Correct order:')}</Text> {question.options.join(' → ')}
                </Text>
              ) : null}
            </View>
          ) : null}

          {question.type === 'match' ? (
            <View className="gap-3">
              <Text weight="bold" className="text-[13px] text-np-text-muted">{t('Tap a word, then its match')}</Text>
              <View className="flex-row gap-2.5">
                <View className="flex-1 gap-2">
                  {(question.options as [string, string][]).map((pair, li) => (
                    <MatchButton key={`l${li}`} number={li + 1} label={pair[0]} tone={matchTone(li, matches[li])} disabled={checked} onPress={() => {
                      if (checked) return;
                      const next = [...matches];
                      next[li] = null;
                      setMatches(next);
                      setActiveLeft(li);
                    }} />
                  ))}
                </View>
                <View className="flex-1 gap-2">
                  {rightOrder.map((ri) => (
                    <MatchButton
                      key={`r${ri}`}
                      number={matches.indexOf(ri) !== -1 ? matches.indexOf(ri) + 1 : null}
                      label={(question.options as [string, string][])[ri][1]}
                      tone={matchTone(matches.indexOf(ri), ri)}
                      disabled={checked}
                      onPress={() => tapRight(ri)}
                    />
                  ))}
                </View>
              </View>
              {checked && !correct ? (
                <Text className="text-[14px] leading-[21px] text-np-text-muted">{(question.options as [string, string][]).map((p) => `${p[0]} = ${p[1]}`).join(' · ')}</Text>
              ) : null}
            </View>
          ) : null}
        </View>
      </ScrollView>

      {!checked ? (
        <View className="absolute left-5 right-5" style={{ bottom: insets.bottom + 24 }}>
          <PrimaryButton title={t('Check answer')} onPress={check} disabled={!canCheck} />
        </View>
      ) : (
        <ResultSheet correct={correct} explanation={question.explanation} last={isLast} busy={busy} onNext={next} />
      )}
    </View>
  );
}

function PictureChoice({ question, selected, checked, onPick }: { question: Question; selected: number | null; checked: boolean; onPick: (i: number) => void }) {
  const t = useT();
  const { c } = useTheme();
  const shadow = useCardShadow();
  return (
    <View className="flex-row flex-wrap" style={{ gap: 10 }}>
      {question.option_images.map((src, oi) => {
        const state = !checked ? (selected === oi ? 'selected' : 'idle') : oi === Number(question.correct_index) ? 'correct' : selected === oi ? 'wrong' : 'muted';
        const border = { idle: c.border, selected: c.primary, correct: c.success, wrong: c.danger, muted: c.border }[state];
        return (
          <Pressable
            key={oi}
            disabled={checked}
            onPress={() => onPick(oi)}
            accessibilityRole="button"
            accessibilityState={{ selected: selected === oi }}
            accessibilityLabel={question.options[oi] || t('Picture :number', { number: oi + 1 })}
            className="gap-2 bg-np-surface"
            style={[{ width: '48%', borderRadius: 16, borderWidth: state === 'idle' || state === 'muted' ? 1 : 3, borderColor: border, padding: state === 'idle' || state === 'muted' ? 6 : 4, opacity: state === 'muted' ? 0.5 : 1, backgroundColor: state === 'correct' ? c.successSoft : state === 'wrong' ? c.dangerSoft : c.surface }, shadow]}
          >
            <Picture src={src} aspect={1} rounded={12} />
            {question.options[oi] ? <Text weight="bold" className="px-1 pb-1 text-[14px]">{question.options[oi]}</Text> : null}
          </Pressable>
        );
      })}
    </View>
  );
}

function MatchButton({ number, label, tone, disabled, onPress }: { number: number | null; label: string; tone: string; disabled: boolean; onPress: () => void }) {
  const { c } = useTheme();
  const style = {
    idle: { border: c.border, bg: c.surface, width: 1 },
    selected: { border: c.primary, bg: c.primarySoft, width: 2 },
    paired: { border: c.accent, bg: c.accentSoft, width: 1 },
    correct: { border: c.success, bg: c.successSoft, width: 2 },
    wrong: { border: c.danger, bg: c.dangerSoft, width: 2 },
  }[tone] ?? { border: c.border, bg: c.surface, width: 1 };
  const filled = tone === 'paired' || tone === 'selected';
  return (
    <Pressable
      onPress={onPress}
      disabled={disabled}
      accessibilityRole="button"
      style={{ minHeight: 52, flexDirection: 'row', alignItems: 'center', gap: 8, paddingVertical: 9 - style.width, paddingHorizontal: 11 - style.width, borderRadius: 12, borderWidth: style.width, borderColor: style.border, backgroundColor: style.bg }}
    >
      {number !== null ? (
        <View style={{ width: 24, height: 24, borderRadius: 12, alignItems: 'center', justifyContent: 'center', backgroundColor: filled ? c.primary : c.surface2 }}>
          <Text weight="extra" style={{ fontSize: 12, color: filled ? c.onPrimary : c.textMuted }}>{String(number)}</Text>
        </View>
      ) : null}
      <Text weight="bold" className="flex-1 text-[15px] leading-[20px]">{label}</Text>
    </Pressable>
  );
}

/** "Correct!" / "Not quite." sheet rising from the bottom (web: .noor-quiz-sheet). */
function ResultSheet({ correct, explanation, last, busy, onNext }: { correct: boolean; explanation: string | null; last: boolean; busy: boolean; onNext: () => void }) {
  const t = useT();
  const { c } = useTheme();
  const insets = useSafeAreaInsets();
  const rise = useRef(new Animated.Value(300)).current;
  useEffect(() => {
    Animated.timing(rise, { toValue: 0, duration: 280, useNativeDriver: true }).start();
  }, [rise]);
  const tone = correct ? { line: c.success, soft: c.successSoft } : { line: c.danger, soft: c.dangerSoft };
  return (
    <Animated.View
      accessibilityLiveRegion="polite"
      className="absolute bottom-0 left-0 right-0 gap-4 bg-np-surface px-5 pt-5"
      style={{ paddingBottom: insets.bottom + 20, borderTopLeftRadius: 24, borderTopRightRadius: 24, borderTopWidth: 3, borderTopColor: tone.line, transform: [{ translateY: rise }], shadowColor: '#0F1B2D', shadowOpacity: 0.16, shadowRadius: 16, elevation: 16 }}
    >
      <View className="flex-row items-start gap-3">
        <View className="h-9 w-9 items-center justify-center rounded-full" style={{ backgroundColor: tone.soft }}>
          <Icon name={correct ? 'check' : 'x'} size={18} color={tone.line} />
        </View>
        <View className="min-w-0 flex-1 gap-1">
          <Text weight="display" style={{ fontSize: 21, lineHeight: 26, color: tone.line }}>{correct ? t('Correct!') : t('Not quite.')}</Text>
          {explanation ? <Text className="text-[14.5px] leading-[21px] text-np-text-muted">{explanation}</Text> : null}
        </View>
      </View>
      <PrimaryButton title={last ? t('See results') : t('Continue')} onPress={onNext} disabled={busy} />
    </Animated.View>
  );
}
