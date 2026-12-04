import { router, useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { ScrollView, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

import { ArticleBlocks } from '@/components/ArticleBlocks';
import { Icon } from '@/components/Icon';
import { Picture } from '@/components/media';
import { Display, Eyebrow, HeroPanel, NoorCard, PrimaryButton, useCardShadow } from '@/components/noor';
import { Empty, Text } from '@/components/ui';
import { getLesson } from '@/content/repo';
import { useT } from '@/i18n';
import { completeLesson, readLesson } from '@/learner/actions';
import { today } from '@/learner/day';
import { getProgress } from '@/learner/local';
import { useData } from '@/lib/useData';
import { useTheme } from '@/theme/theme';
import { FloatingBack } from '@/components/FloatingBack';

/** Lessons already counted as read today (once a day each is enough for the streak). */
const readToday = new Set<string>();
const markRead = (lessonId: number) => {
  const key = `${today()}:${lessonId}`;
  if (readToday.has(key)) return;
  readToday.add(key);
  readLesson(lessonId).catch(() => readToday.delete(key));
};

/** A lesson (web: pages/lesson-show), read from the phone. Reading to the end counts for the streak. */
export default function LessonScreen() {
  const t = useT();
  const { c } = useTheme();
  const insets = useSafeAreaInsets();
  const shadow = useCardShadow();
  const { id } = useLocalSearchParams<{ id: string }>();
  const data = useData(async () => ({ lesson: await getLesson(Number(id)), progress: (await getProgress()).get(Number(id)) }), [id]);
  const [busy, setBusy] = useState(false);

  if (!data) return <View className="flex-1 bg-np-bg" />;
  const { lesson, progress } = data;
  if (!lesson) {
    return (
      <View className="flex-1 bg-np-bg" style={{ paddingTop: insets.top + 80 }}>
        <FloatingBack onPress={() => router.back()} />
        <Empty icon="cloud-off" title={t('Not found.')} text={t('This lesson is not on your phone yet. It will download the next time you are online.')} />
      </View>
    );
  }

  const hasHero = lesson.content.some((b) => b.type === 'hero');
  const hasQuiz = (lesson.quiz?.questions.length ?? 0) > 0;
  const back = () => (router.canGoBack() ? router.back() : router.replace(`/path/${lesson.level.path.id}`));

  const finish = async () => {
    setBusy(true);
    await completeLesson(lesson.id);
    setBusy(false);
    router.replace({ pathname: '/complete/[id]', params: { id: String(lesson.id), passed: '1', score: '100' } });
  };

  return (
    <View className="flex-1 bg-np-bg">
      <ScrollView
        contentContainerStyle={{ paddingBottom: 130 }}
        scrollEventThrottle={200}
        onScroll={({ nativeEvent: e }) => {
          // Reached the end of the lesson.
          if (e.layoutMeasurement.height + e.contentOffset.y >= e.contentSize.height - 160) markRead(lesson.id);
        }}
      >
        <HeroPanel variant={hasHero ? 'joined' : lesson.cover_image_url ? 'overlap' : 'flat'} bleed={22}>
          <View className="flex-row items-center gap-2.5" style={{ minHeight: 44 }}>
            <View style={{ width: 44, height: 44 }} />
            <View className="min-w-0 flex-1">
              <Eyebrow onHero>{`${lesson.level.title} · ${t('Level :number', { number: lesson.position_in_path ?? '' })}`}</Eyebrow>
            </View>
          </View>
          {!hasHero ? (
            <View className="gap-2">
              <Display size={30} className="text-np-on-hero">{lesson.title}</Display>
              {lesson.summary ? <Text className="text-[15px] leading-[22px] text-white/70">{lesson.summary}</Text> : null}
            </View>
          ) : null}
        </HeroPanel>

        <View className="gap-[22px] px-[22px]" style={{ marginTop: !hasHero && lesson.cover_image_url ? -56 : hasHero ? 0 : 22 }}>
          {lesson.cover_image_url && !hasHero ? (
            <View className="overflow-hidden border border-np-border" style={[{ borderRadius: 16, height: 190 }, shadow]}>
              <Picture src={lesson.cover_image_url} height={190} rounded={16} />
            </View>
          ) : null}

          <ArticleBlocks blocks={lesson.content} cover={lesson.cover_image_url} />

          {lesson.content.length === 0 ? (
            <NoorCard style={{ padding: 20, alignItems: 'center', gap: 10 }}>
              <Icon name="pencil" size={30} color={c.accent} />
              <Text weight="extra" className="text-[16px]">{t('This lesson is being prepared')}</Text>
              <Text className="text-center text-[14px] leading-[21px] text-np-text-muted">{t('Its full content is coming soon, in shaa Allah. You can mark it as done and continue.')}</Text>
            </NoorCard>
          ) : null}

          {lesson.next_lesson ? (
            <View className="gap-2 border-t border-np-border pt-1.5">
              <Text weight="extra" className="pt-4 text-[12px] uppercase tracking-[1px] text-np-text-muted">{t('Up next')}</Text>
              <Display size={20}>{lesson.next_lesson.title}</Display>
            </View>
          ) : null}
        </View>
      </ScrollView>

      <FloatingBack onPress={back} label={t('Back to the journey')} />

      {hasQuiz || !progress?.completed_at ? (
        <View className="absolute border border-np-border bg-np-surface" style={[{ left: 16, right: 16, bottom: insets.bottom + 18, height: 68, padding: 7, borderRadius: 16 }, shadow]}>
          {hasQuiz ? (
            <PrimaryButton
              title={progress?.quiz_answers ? t('Review the quiz') : t("I'm ready — take the quiz")}
              icon="check"
              onPress={() => {
                markRead(lesson.id);
                router.push(progress?.quiz_answers ? `/quiz/${lesson.id}?review=1` : `/quiz/${lesson.id}`);
              }}
              style={{ flex: 1 }}
            />
          ) : (
            <PrimaryButton title={t('Mark as complete')} onPress={finish} disabled={busy} style={{ flex: 1 }} />
          )}
        </View>
      ) : null}
    </View>
  );
}
