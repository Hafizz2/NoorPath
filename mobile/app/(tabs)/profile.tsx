import { router } from 'expo-router';
import { Linking, View } from 'react-native';

import { Icon } from '@/components/Icon';
import { NAV_SPACE } from '@/components/noor';
import { Card, Hero, Row, Screen, SectionTitle, Text } from '@/components/ui';
import { getBadges, getLessonIndex, getSupport } from '@/content/repo';
import { useT } from '@/i18n';
import { currentStreak, getEarnedBadges, getProgress, statsStore, userStore } from '@/learner/local';
import { useData } from '@/lib/useData';
import { useTheme } from '@/theme/theme';

/** The learner: progress numbers, badges, and the way to settings. */
export default function Profile() {
  const t = useT();
  const { c } = useTheme();
  const user = userStore.use();
  const stats = statsStore.use();
  const data = useData(async () => {
    const [badges, earned, progress, index] = await Promise.all([getBadges(), getEarnedBadges(), getProgress(), getLessonIndex()]);
    const earnedIds = new Set(earned.map((b) => b.id));
    return { badges: badges.map((b) => ({ ...b, earned: earnedIds.has(b.id) })), lessonsDone: [...progress.values()].filter((p) => p.completed_at).length, lessonsTotal: index.length };
  });

  const support = useData(getSupport);

  return (
    <Screen padded={false} contentContainerStyle={{ paddingBottom: NAV_SPACE }}>
      <Hero eyebrow={t('Profile')} title={user?.name ?? ''} subtitle={user?.email} />
      <View className="gap-4 px-5">
        <View className="flex-row gap-2.5">
          <Tile icon="flame" color={c.flame} value={currentStreak(stats)} label={t('Day streak')} />
          <Tile icon="trophy" color={c.accent} value={stats.longest_streak_days} label={t('Longest streak')} />
        </View>
        <View className="flex-row gap-2.5">
          <Tile icon="book-open" color={c.primaryText} value={`${data?.lessonsDone ?? 0}/${data?.lessonsTotal ?? 0}`} label={t('Lessons')} />
          <Tile icon="star" color={c.accent} value={stats.points_total} label={t('Points')} />
        </View>

        {data?.badges.length ? (
          <>
            <SectionTitle>{t('Badges')}</SectionTitle>
            <View className="flex-row flex-wrap gap-2.5">
              {data.badges.map((badge) => (
                <View key={badge.id} className={`w-[31%] items-center gap-1.5 rounded-2xl border border-np-border bg-np-surface p-3 ${badge.earned ? '' : 'opacity-40'}`} accessible accessibilityLabel={`${badge.name}${badge.earned ? '' : ', ' + t('Locked')}`}>
                  <Icon name={badge.icon || 'award'} size={26} color={badge.earned ? c.accent : c.textFaint} />
                  <Text weight="bold" numberOfLines={2} className="text-center text-xs">{badge.name}</Text>
                </View>
              ))}
            </View>
          </>
        ) : null}

        <Card className="gap-0 py-1">
          <Row icon="book-open" title={t('Guides')} onPress={() => router.push('/guides')} />
          <Row icon="users" title={t('Mentors')} onPress={() => router.push('/mentors')} />
          <Row icon="search" title={t('Search')} onPress={() => router.push('/search')} />
          <Row icon="settings" title={t('Settings')} subtitle={t('Language, downloads, reminders, account')} onPress={() => router.push('/settings')} />
          <Row icon="info" title={t('About us')} onPress={() => router.push('/page/about')} />
        </Card>

        {support && (support.telegram_url || support.phone_url) ? (
          <>
            <SectionTitle>{t('Help & support')}</SectionTitle>
            <Card className="gap-0 py-1">
              <Text className="pb-1 pt-2 text-[13px] text-np-text-muted">{t("Reach out any time — we're happy to help.")}</Text>
              {support.telegram_url ? (
                <Row icon="send" title={t('Telegram')} subtitle={'@' + support.telegram} onPress={() => Linking.openURL(support.telegram_url!)} />
              ) : null}
              {support.phone_url ? <Row icon="phone" title={t('Call us')} subtitle={support.phone} onPress={() => Linking.openURL(support.phone_url!)} /> : null}
            </Card>
          </>
        ) : null}
      </View>
    </Screen>
  );
}

function Tile({ icon, color, value, label }: { icon: string; color: string; value: number | string; label: string }) {
  return (
    <View className="flex-1 gap-1 rounded-2xl border border-np-border bg-np-surface p-4" accessible accessibilityLabel={`${value} ${label}`}>
      <Icon name={icon} size={20} color={color} />
      <Text weight="extra" className="text-xl">{String(value)}</Text>
      <Text className="text-xs text-np-text-muted">{label}</Text>
    </View>
  );
}
