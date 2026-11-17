import { router, useLocalSearchParams } from 'expo-router';
import { useMemo, useState } from 'react';
import { Pressable, View } from 'react-native';

import { OptionButton } from '@/components/ArticleBlocks';
import { Icon } from '@/components/Icon';
import { AudioPlayer, Picture } from '@/components/media';
import { Button, ProgressBar, Screen, Text } from '@/components/ui';
import { getLesson } from '@/content/repo';
import type { Question } from '@/content/types';
import { useT } from '@/i18n';
import { submitQuiz } from '@/learner/actions';
import { isCorrect, shuffledPositions, type Answer } from '@/learner/quiz';
import { useData } from '@/lib/useData';
import { useTheme } from '@/theme/theme';

/** The lesson quiz, one question at a time, checked on the phone (the server checks again when it syncs). */
export default function QuizScreen() {
  const t = useT();
  const { c } = useTheme();
  const { id } = useLocalSearchParams<{ id: string }>();
  const lesson = useData(() => getLesson(Number(id)), [id]);
  const [index, setIndex] = useState(0);
  const [answers, setAnswers] = useState<Record<number, Answer>>({});
  const [checked, setChecked] = useState(false);
  const [busy, setBusy] = useState(false);

  if (lesson === undefined) return null;
  const questions = lesson?.quiz?.questions ?? [];
  if (!lesson || !questions.length) {
    return (
      <Screen>
        <Text weight="bold">{t('This lesson has no quiz.')}</Text>
        <Button title={t('Back')} variant="secondary" onPress={() => router.back()} />
      </Screen>
    );
  }

  const question = questions[index];
  const answer = answers[question.id] ?? null;
  const correct = isCorrect(question, answer);
  const answered = Array.isArray(answer) ? answer.length === question.options.length : answer !== null;
  const last = index === questions.length - 1;

  const next = async () => {
    if (!checked) return setChecked(true);
    if (!last) {
      setChecked(false);
      setIndex(index + 1);
      return;
    }
    setBusy(true);
    await submitQuiz(lesson.id, answers);
    router.replace({ pathname: '/complete/[id]', params: { id: String(lesson.id), quiz: '1' } });
  };

  return (
    <Screen>
      <View className="flex-row items-center gap-3">
        <Pressable onPress={() => router.back()} accessibilityRole="button" accessibilityLabel={t('Close')} className="h-11 w-11 items-center justify-center rounded-full bg-np-surface-2">
          <Icon name="x" size={20} color={c.text} />
        </Pressable>
        <ProgressBar value={(index + (checked ? 1 : 0)) / questions.length} className="flex-1" tall />
        <Text weight="bold" className="text-np-text-muted">{`${index + 1}/${questions.length}`}</Text>
      </View>

      {question.audio_url ? <AudioPlayer src={question.audio_url} compact /> : null}
      {question.image_url ? <Picture src={question.image_url} aspect={16 / 10} /> : null}
      <Text weight="extra" className="text-[22px] leading-[30px]" accessibilityRole="header">{question.question}</Text>
      {question.note_text ? (
        <View className="gap-1 rounded-2xl bg-np-surface-2 p-3">
          <Text className="text-[15px] leading-[23px]">{question.note_text}</Text>
          {question.note_citation ? <Text weight="bold" className="text-xs text-np-primary-text">{question.note_citation}</Text> : null}
        </View>
      ) : null}

      <QuestionInput key={question.id} question={question} answer={answer} locked={checked} onChange={(a) => setAnswers((all) => ({ ...all, [question.id]: a }))} />

      {checked ? (
        <View className={`gap-1.5 rounded-2xl p-4 ${correct ? 'bg-np-success-soft' : 'bg-np-danger-soft'}`} accessibilityLiveRegion="polite">
          <Text weight="extra" className={correct ? 'text-np-success' : 'text-np-danger'}>{correct ? t('Correct!') : t('Not quite.')}</Text>
          {question.explanation ? <Text className="text-[15px] leading-[23px]">{question.explanation}</Text> : null}
        </View>
      ) : null}

      <Button title={!checked ? t('Check') : last ? t('See my result') : t('Next question')} onPress={next} disabled={!answered} loading={busy} />
    </Screen>
  );
}

function QuestionInput({ question, answer, locked, onChange }: { question: Question; answer: Answer; locked: boolean; onChange: (a: Answer) => void }) {
  const t = useT();
  const correctIndex = Number(question.correct_index);
  const stateOf = (i: number) =>
    !locked ? (answer === i ? 'selected' : 'idle') : i === correctIndex ? 'correct' : answer === i ? 'wrong' : 'muted';

  if (question.type === 'image_choice') {
    return (
      <View className="flex-row flex-wrap gap-2.5">
        {question.option_images.map((src, i) => (
          <Pressable
            key={i}
            disabled={locked}
            onPress={() => onChange(i)}
            accessibilityRole="button"
            accessibilityState={{ selected: answer === i }}
            className={`w-[48%] gap-2 rounded-2xl border-2 p-1.5 ${stateOf(i) === 'correct' ? 'border-np-success' : stateOf(i) === 'wrong' ? 'border-np-danger' : answer === i ? 'border-np-primary' : 'border-np-border'}`}
          >
            <Picture src={src} aspect={1} rounded={12} alt={question.options[i]} />
            {question.options[i] ? <Text weight="bold" className="px-1 pb-1 text-center">{question.options[i]}</Text> : null}
          </Pressable>
        ))}
      </View>
    );
  }

  if (question.type === 'order') return <OrderInput question={question} answer={answer} locked={locked} onChange={onChange} />;
  if (question.type === 'match') return <MatchInput question={question} answer={answer} locked={locked} onChange={onChange} />;

  // choice, true_false
  const labels: string[] = question.type === 'true_false' && !question.options?.length ? [t('True'), t('False')] : question.options;
  return (
    <View className="gap-2.5">
      {labels.map((label, i) => (
        <OptionButton key={i} letter={question.type === 'true_false' ? undefined : 'ABCDEF'[i]} label={String(label)} state={stateOf(i)} disabled={locked} onPress={() => onChange(i)} />
      ))}
    </View>
  );
}

/** Put in order: tap the items in the right order (tap again to take one back). */
function OrderInput({ question, answer, locked, onChange }: { question: Question; answer: Answer; locked: boolean; onChange: (a: Answer) => void }) {
  const t = useT();
  const shuffled = useMemo(() => shuffledPositions(question.options.length), [question.id]); // eslint-disable-line react-hooks/exhaustive-deps
  const picked = Array.isArray(answer) ? answer : [];
  const toggle = (pos: number) => onChange(picked.includes(pos) ? picked.filter((p) => p !== pos) : [...picked, pos]);
  return (
    <View className="gap-2.5">
      <Text className="text-sm text-np-text-muted">{t('Tap the items in the right order.')}</Text>
      {shuffled.map((pos) => {
        const at = picked.indexOf(pos);
        const state = !locked ? (at >= 0 ? 'selected' : 'idle') : at === pos ? 'correct' : 'wrong';
        return <OptionButton key={pos} letter={at >= 0 ? String(at + 1) : '·'} label={String(question.options[pos])} state={state} disabled={locked} onPress={() => toggle(pos)} />;
      })}
    </View>
  );
}

/** Match pairs: for each item on the left, pick its partner. */
function MatchInput({ question, answer, locked, onChange }: { question: Question; answer: Answer; locked: boolean; onChange: (a: Answer) => void }) {
  const t = useT();
  const pairs = question.options as [string, string][];
  const rights = useMemo(() => shuffledPositions(pairs.length), [question.id]); // eslint-disable-line react-hooks/exhaustive-deps
  const picked = Array.isArray(answer) ? answer : [];
  const current = picked.length;
  return (
    <View className="gap-3">
      {pairs.map(([left], i) => (
        <View key={i} className={`gap-1.5 rounded-2xl border p-3 ${i === current && !locked ? 'border-np-primary bg-np-primary-soft' : 'border-np-border bg-np-surface'}`}>
          <Text weight="extra">{left}</Text>
          <Text className={`text-[15px] ${picked[i] === undefined ? 'text-np-text-faint' : locked ? (picked[i] === i ? 'text-np-success' : 'text-np-danger') : 'text-np-text'}`}>
            {picked[i] === undefined ? (i === current ? t('Choose its match below') : '—') : `→ ${pairs[picked[i]][1]}`}
          </Text>
          {locked && picked[i] !== i ? <Text weight="bold" className="text-sm text-np-success">{`✓ ${pairs[i][1]}`}</Text> : null}
        </View>
      ))}
      {!locked && current < pairs.length ? (
        <View className="flex-row flex-wrap gap-2">
          {rights
            .filter((pos) => !picked.includes(pos))
            .map((pos) => (
              <Pressable key={pos} onPress={() => onChange([...picked, pos])} accessibilityRole="button" className="min-h-[44px] justify-center rounded-xl border border-b-[3px] border-np-border bg-np-surface px-4">
                <Text weight="bold">{pairs[pos][1]}</Text>
              </Pressable>
            ))}
        </View>
      ) : null}
      {!locked && picked.length ? (
        <Pressable onPress={() => onChange(picked.slice(0, -1))} className="self-start rounded-full bg-np-surface-2 px-4 py-2" accessibilityRole="button">
          <Text weight="bold" className="text-sm">{t('Undo')}</Text>
        </Pressable>
      ) : null}
    </View>
  );
}
