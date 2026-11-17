import { router, useLocalSearchParams } from 'expo-router';
import { View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

import { Icon } from '@/components/Icon';
import { Button, Text } from '@/components/ui';
import { getLesson } from '@/content/repo';
import { useT } from '@/i18n';
import { currentStreak, getProgress, statsStore } from '@/learner/local';
import { starsFor } from '@/learner/quiz';
import { useData } from '@/lib/useData';
import { useTheme } from '@/theme/theme';

/** After a lesson or its quiz: the result, stars, streak and what's next. */
export default function Complete() {
  const t = useT();
  const { c } = useTheme();
  const insets = useSafeAreaInsets();
  const { id, quiz } = useLocalSearchParams<{ id: string; quiz?: string }>();
  const data = useData(async () => ({ lesson: await getLesson(Number(id)), progress: (await getProgress()).get(Number(id)) }), [id]);
  const stats = statsStore.use();
  if (!data?.lesson) return null;
  const { lesson, progress } = data;
  const score = progress?.quiz_score_percent ?? null;
  const passed = !quiz || !!progress?.quiz_passed;

  return (
    <View className="flex-1 bg-np-hero px-6" style={{ paddingTop: insets.top + 48, paddingBottom: insets.bottom + 20 }}>
      <View className="flex-1 items-center justify-center gap-5">
        <View className="h-24 w-24 items-center justify-center rounded-full bg-white/10">
          <Icon name={passed ? 'trophy' : 'rotate-ccw'} size={44} color={c.heroAccent} />
        </View>
        <Text weight="extra" className="text-center text-[28px] leading-[34px] text-white" accessibilityRole="header">
          {passed ? t('Lesson complete — MashaAllah!') : t('Almost there')}
        </Text>
        {quiz && score !== null ? (
          <>
            <View className="flex-row gap-1">
              {[1, 2, 3].map((n) => (
                <Icon key={n} name={passed && n <= starsFor(score) ? 'star-filled' : 'star'} size={30} color={c.heroAccent} />
              ))}
            </View>
            <Text weight="bold" className="text-center text-lg text-white/80">{t('You scored :score%', { score })}</Text>
          </>
        ) : null}
        {!passed ? (
          <Text className="text-center text-[15px] leading-[23px] text-white/70">{t('Read the lesson again and try the quiz once more. You can do it!')}</Text>
        ) : (
          <View className="flex-row items-center gap-2 rounded-full bg-white/10 px-4 py-2">
            <Icon name="flame" size={18} color={c.flame} />
            <Text weight="extra" className="text-white">{t(':count day streak', { count: currentStreak(stats) })}</Text>
          </View>
        )}
      </View>
      <View className="gap-3">
        {passed && lesson.next_lesson ? (
          <Button title={t('Next lesson')} icon="arrow-right" className="bg-np-hero-accent" onPress={() => router.replace(`/lesson/${lesson.next_lesson!.id}`)} />
        ) : !passed ? (
          <Button title={t('Try again')} icon="refresh" className="bg-np-hero-accent" onPress={() => router.replace(`/quiz/${lesson.id}`)} />
        ) : null}
        <Button title={t('Back to journey')} variant="ghost" className="border border-white/30" onPress={() => router.replace(`/path/${lesson.level.path.id}`)} />
      </View>
    </View>
  );
}
