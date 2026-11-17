import { router } from 'expo-router';
import { Pressable, View } from 'react-native';

import { Icon } from '@/components/Icon';
import { Button, Card, Hero, IconTile, ProgressBar, Screen, SectionTitle, SyncChip, Text } from '@/components/ui';
import { getGuides } from '@/content/repo';
import { updating } from '@/content/updates';
import { useT } from '@/i18n';
import { currentStreak, statsStore, userStore } from '@/learner/local';
import { nextLesson, tasksFor } from '@/learner/selectors';
import { useData } from '@/lib/useData';
import { useTheme } from '@/theme/theme';

/** Home: streak and points, continue the journey, today's tasks, guides. */
export default function Home() {
  const t = useT();
  const { c } = useTheme();
  const user = userStore.use();
  const stats = statsStore.use();
  const isUpdating = updating.use();
  const next = useData(nextLesson);
  const tasks = useData(() => tasksFor());
  const guides = useData(getGuides);
  const done = tasks?.filter((task) => task.done).length ?? 0;

  return (
    <View className="flex-1 bg-np-bg">
      <Screen padded={false}>
        <Hero eyebrow={t('Assalamu alaikum')} title={user?.name ?? 'Rihla'}>
          <View className="flex-row gap-2">
            <Stat icon="flame" color={c.flame} value={currentStreak(stats)} label={t('Day streak')} />
            <Stat icon="star" color={c.heroAccent} value={stats.points_total} label={t('Points')} />
            <Stat icon="gem" color={c.gem} value={stats.gems_total} label={t('Gems')} />
          </View>
        </Hero>

        <View className="gap-4 px-5">
          <View className="flex-row flex-wrap items-center gap-2">
            <SyncChip />
            {isUpdating ? (
              <View className="flex-row items-center gap-1.5 rounded-full bg-np-surface-2 px-3 py-1.5">
                <Icon name="download" size={14} color={c.textMuted} />
                <Text weight="bold" className="text-xs text-np-text-muted">{t('Updating lessons…')}</Text>
              </View>
            ) : null}
          </View>

          {next ? (
            <Card className="gap-3">
              <Text weight="extra" className="text-[13px] uppercase tracking-wider text-np-primary-text">
                {next.started ? t('Continue learning') : t('Start here')}
              </Text>
              <Text weight="extra" className="text-xl leading-7">{next.title}</Text>
              <Text className="text-[13px] text-np-text-muted">{`${next.pathTitle} · ${next.position} / ${next.total}`}</Text>
              <ProgressBar value={(next.position - 1) / Math.max(1, next.total)} />
              <Button title={next.started ? t('Continue') : t('Start learning')} icon="arrow-right" onPress={() => router.push(`/lesson/${next.id}`)} />
            </Card>
          ) : next === null ? (
            <Card className="items-center gap-2">
              <IconTile name="trophy" tone="accent" />
              <Text weight="extra" className="text-center text-lg">{t('Journey complete — MashaAllah!')}</Text>
            </Card>
          ) : null}

          <SectionTitle
            action={
              <Pressable onPress={() => router.push('/(tabs)/daily')} accessibilityRole="link">
                <Text weight="bold" className="text-np-primary-text">{t('See all')}</Text>
              </Pressable>
            }
          >
            {t('Daily tasks')}
          </SectionTitle>
          <Card onPress={() => router.push('/(tabs)/daily')} className="flex-row items-center gap-3">
            <IconTile name="square-check" tone="success" />
            <View className="flex-1 gap-1.5">
              <Text weight="bold">{t(':done of :total done today', { done, total: tasks?.length ?? 0 })}</Text>
              <ProgressBar value={tasks?.length ? done / tasks.length : 0} />
            </View>
          </Card>

          {guides?.length ? (
            <>
              <SectionTitle>{t('Guides')}</SectionTitle>
              {guides.slice(0, 4).map((guide) => (
                <Card key={guide.slug} onPress={() => router.push(`/guide/${guide.slug}`)} className="flex-row items-center gap-3">
                  <IconTile name="book-open" tone="accent" />
                  <View className="flex-1 gap-0.5">
                    <Text weight="bold">{guide.title}</Text>
                    {guide.summary ? <Text numberOfLines={2} className="text-[13px] text-np-text-muted">{guide.summary}</Text> : null}
                  </View>
                  <Icon name="chevron-right" size={18} color={c.textFaint} />
                </Card>
              ))}
            </>
          ) : null}

          <Pressable onPress={() => router.push('/search')} accessibilityRole="search" className="mt-1 min-h-[52px] flex-row items-center gap-3 rounded-2xl border border-np-border bg-np-surface px-4">
            <Icon name="search" size={18} color={c.textFaint} />
            <Text className="text-np-text-faint">{t('Search lessons and guides')}</Text>
          </Pressable>
        </View>
      </Screen>
    </View>
  );
}

function Stat({ icon, color, value, label }: { icon: string; color: string; value: number; label: string }) {
  return (
    <View className="flex-1 gap-1 rounded-2xl bg-white/10 p-3" accessible accessibilityLabel={`${value} ${label}`}>
      <View className="flex-row items-center gap-1.5">
        <Icon name={icon} size={16} color={color} />
        <Text weight="extra" className="text-lg text-white">{value}</Text>
      </View>
      <Text className="text-xs text-white/70">{label}</Text>
    </View>
  );
}
