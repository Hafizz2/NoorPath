import { router, useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { View } from 'react-native';

import { ArticleBlocks } from '@/components/ArticleBlocks';
import { Button, Card, Hero, Screen, Text } from '@/components/ui';
import { getLesson } from '@/content/repo';
import { useT } from '@/i18n';
import { completeLesson } from '@/learner/actions';
import { getProgress } from '@/learner/local';
import { useData } from '@/lib/useData';

/** A lesson, read from the phone. Ends with the quiz, or "Mark as complete" when there is none. */
export default function LessonScreen() {
  const t = useT();
  const { id } = useLocalSearchParams<{ id: string }>();
  const data = useData(async () => ({ lesson: await getLesson(Number(id)), progress: (await getProgress()).get(Number(id)) }), [id]);
  const [busy, setBusy] = useState(false);

  if (!data) return null;
  const { lesson, progress } = data;
  if (!lesson) {
    return (
      <Screen padded={false}>
        <Hero back title={t('Not found.')} subtitle={t('This lesson is not on your phone yet. It will download the next time you are online.')} />
      </Screen>
    );
  }

  const hasQuiz = (lesson.quiz?.questions.length ?? 0) > 0;
  const hasHero = lesson.content[0]?.type === 'hero';

  const finish = async () => {
    setBusy(true);
    await completeLesson(lesson.id);
    setBusy(false);
    router.replace({ pathname: '/complete/[id]', params: { id: String(lesson.id) } });
  };

  return (
    <Screen padded={false}>
      <Hero back eyebrow={`${lesson.level.path.title} · ${lesson.level.title}`} title={hasHero ? '' : lesson.title} subtitle={hasHero ? null : lesson.summary} />
      <View className="gap-6 px-5">
        <ArticleBlocks blocks={lesson.content} cover={lesson.cover_image_url} />

        <Card className="gap-3">
          {progress?.completed_at ? <Text weight="bold" className="text-np-success">{t('You finished this lesson.')}</Text> : null}
          {hasQuiz ? (
            <Button title={progress?.quiz_passed ? t('Take the quiz again') : t('Start the quiz')} icon="square-check" onPress={() => router.push(`/quiz/${lesson.id}`)} />
          ) : !progress?.completed_at ? (
            <Button title={t('Mark as complete')} icon="check" onPress={finish} loading={busy} />
          ) : null}
          {lesson.next_lesson ? (
            <Button title={t('Next lesson')} variant="secondary" icon="arrow-right" onPress={() => router.replace(`/lesson/${lesson.next_lesson!.id}`)} />
          ) : null}
        </Card>
      </View>
    </Screen>
  );
}
