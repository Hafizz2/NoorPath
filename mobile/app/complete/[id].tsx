import { router, useLocalSearchParams } from 'expo-router';
import { ScrollView, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

import { Icon } from '@/components/Icon';
import { Display, Eyebrow, HeroPanel, NoorCard, PrimaryButton, SecondaryButton, Tile } from '@/components/noor';
import { Text } from '@/components/ui';
import { getLesson } from '@/content/repo';
import { useT } from '@/i18n';
import { currentStreak, statsStore } from '@/learner/local';
import { nextLesson } from '@/learner/selectors';
import { useData } from '@/lib/useData';
import { useTheme } from '@/theme/theme';

/** After a lesson or its quiz (web: pages/lesson-complete): result, accuracy, streak, time, gems, what's next. */
export default function Complete() {
  const t = useT();
  const { c } = useTheme();
  const insets = useSafeAreaInsets();
  const params = useLocalSearchParams<{ id: string; quiz?: string; passed?: string; score?: string; points?: string; gems?: string; seconds?: string }>();
  const stats = statsStore.use();
  const data = useData(async () => ({ lesson: await getLesson(Number(params.id)), next: await nextLesson() }), [params.id]);
  if (!data?.lesson) return <View className="flex-1 bg-np-bg" />;
  const { lesson, next } = data;

  const passed = params.passed !== '0';
  const score = Number(params.score ?? 100);
  const seconds = Number(params.seconds ?? 0);
  const pathId = lesson.level.path.id;
  const journeyDone = passed && (!next || next.pathId !== pathId);

  const eyebrow = journeyDone ? lesson.level.path.title : `${lesson.level.path.title} · ${t('Level :number', { number: lesson.position_in_path ?? '' })}`;
  const summary = !passed
    ? t('You scored :percent%. Review the lesson and try again.', { percent: score })
    : !journeyDone && next
      ? t('You now know :lesson. Up next: :next.', { lesson: lesson.title, next: next.title })
      : next
        ? t('You finished :journey. Your next journey: :next.', { journey: lesson.level.path.title, next: next.pathTitle })
        : t("You've finished every journey so far. New journeys are coming soon, in shaa Allah.");
  // The Journey tab shows the journey the learner is on, with the nav bar.
  const toJourney = () => router.dismissTo('/(tabs)/journey');
  const nextAction = journeyDone
    ? next
      ? { label: t('Start next journey'), go: toJourney }
      : { label: t('Back to home'), go: () => router.replace('/(tabs)') }
    : { label: t('Next level'), go: toJourney };

  return (
    <ScrollView className="flex-1 bg-np-bg" contentContainerStyle={{ flexGrow: 1, paddingBottom: insets.bottom + 24 }}>
      <HeroPanel variant="flat" style={{ alignItems: 'center', gap: 12, paddingTop: insets.top + 36 }}>
        <View className="h-[104px] w-[104px] items-center justify-center rounded-full" style={{ borderWidth: 1.5, borderColor: 'rgba(212,166,70,0.45)' }}>
          <View className="h-[76px] w-[76px] items-center justify-center rounded-full" style={{ backgroundColor: passed ? c.heroAccent : 'rgba(255,255,255,0.85)' }}>
            <Icon name={passed ? 'check' : 'refresh'} size={passed ? 34 : 30} color="#0B1220" />
          </View>
        </View>
        <Eyebrow onHero>{eyebrow}</Eyebrow>
        <Display size={32} className="text-center text-np-on-hero">{passed ? (journeyDone ? t('Journey complete') : t('MashaAllah, well done')) : t('Almost there!')}</Display>
        <Text className="max-w-[300px] text-center text-[15px] leading-[22px] text-white/70">{summary}</Text>
      </HeroPanel>

      <View className="flex-1 gap-[18px] px-5 pt-[18px]">
        <NoorCard style={{ paddingVertical: 14, paddingHorizontal: 4, flexDirection: 'row' }}>
          {[
            [`${score}%`, t('Accuracy')],
            [t(':count days', { count: currentStreak(stats) }), t('Current streak')],
            [`${Math.floor(seconds / 60)}:${String(seconds % 60).padStart(2, '0')}`, t('Time')],
          ].map(([value, label], i) => (
            <View key={label} className="flex-1 items-center gap-0.5" style={i ? { borderLeftWidth: 1, borderLeftColor: c.border } : undefined}>
              <Display size={22}>{value}</Display>
              <Text weight="bold" className="text-[13px] text-np-text-muted">{label}</Text>
            </View>
          ))}
        </NoorCard>

        <NoorCard style={{ paddingVertical: 14, paddingHorizontal: 16, flexDirection: 'row', alignItems: 'center', gap: 14 }}>
          <Tile icon="gem" background={c.accentSoft} color={c.accent} />
          <View className="flex-1">
            <Text weight="extra" className="text-[16px]">{t('+:count gems added to your bag', { count: Number(params.gems ?? 0) })}</Text>
            <Text className="text-[13px] text-np-text-muted">{`+${Number(params.points ?? 0)} ${t('XP')}`}</Text>
          </View>
          <Display size={20}>{String(stats.gems_total)}</Display>
        </NoorCard>

        <View className="flex-1" />

        <View className="gap-3">
          {passed ? (
            <PrimaryButton title={nextAction.label} icon="play" onPress={nextAction.go} />
          ) : (
            <PrimaryButton title={t('Try again')} icon="play" onPress={() => router.replace(`/quiz/${lesson.id}`)} />
          )}
          {passed && journeyDone ? <SecondaryButton title={t('See the finished journey')} onPress={() => router.replace(`/path/${pathId}`)} /> : null}
          <SecondaryButton title={t('Review lesson')} onPress={() => router.replace(`/lesson/${lesson.id}`)} />
        </View>
      </View>
    </ScrollView>
  );
}
