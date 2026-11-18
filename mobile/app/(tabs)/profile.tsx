import { router } from 'expo-router';
import { Linking, Pressable, ScrollView, View } from 'react-native';

import { confirmSignOut } from '@/auth/confirmSignOut';
import { Icon } from '@/components/Icon';
import { Picture } from '@/components/media';
import { Display, HERO_OVERLAP, HeroButton, HeroPanel, NAV_SPACE, NoorCard, Track } from '@/components/noor';
import { Card, Row, SectionTitle, Text } from '@/components/ui';
import { getBadges, getCities, getSupport } from '@/content/repo';
import { localeStore, useT } from '@/i18n';
import { currentStreak, getEarnedBadges, getProgress, statsStore, userStore } from '@/learner/local';
import { nextLesson, pathsWithProgress } from '@/learner/selectors';
import { longDate, timeInIslam } from '@/learner/shahada';
import { useData } from '@/lib/useData';
import { pendingCount } from '@/sync/queue';
import { useTheme } from '@/theme/theme';

/** The learner, as on the web profile: who they are, their numbers, badges, their course, and their details. */
export default function Profile() {
  const t = useT();
  const { c } = useTheme();
  const locale = localeStore.use();
  const user = userStore.use();
  const stats = statsStore.use();
  const pending = pendingCount.use();

  const data = useData(async () => {
    const [badges, earned, progress, cities, next, paths] = await Promise.all([getBadges(), getEarnedBadges(), getProgress(), getCities(), nextLesson(), pathsWithProgress()]);
    const earnedIds = new Set(earned.map((b) => b.id));
    const completed = [...progress.values()].filter((p) => p.completed_at);
    // The course they are on: the one with their next lesson, else the first.
    const course = paths.find((p) => p.path.id === next?.pathId) ?? paths[0] ?? null;
    return {
      badges: [...badges.filter((b) => earnedIds.has(b.id)).map((b) => ({ ...b, earned: true })), ...badges.filter((b) => !earnedIds.has(b.id)).map((b) => ({ ...b, earned: false }))],
      earnedCount: earnedIds.size,
      lessonsDone: completed.length,
      // As the web: 3 stars from 90 %, 2 from 75 %, otherwise 1.
      stars: completed.reduce((sum, p) => sum + ((p.quiz_score_percent ?? 0) >= 90 ? 3 : (p.quiz_score_percent ?? 0) >= 75 ? 2 : 1), 0),
      cityName: cities.find((city) => city.id === user?.city_id)?.name ?? user?.city_name ?? null,
      course,
      levelTitle: next && course?.path.id === next.pathId ? (course.path.levels.find((level) => level.id === next.levelId)?.title ?? null) : null,
    };
  });
  const support = useData(getSupport);
  const editDetails = () => router.push('/profile-edit');

  return (
    <ScrollView className="flex-1 bg-np-bg" contentContainerStyle={{ paddingBottom: NAV_SPACE }}>
      <HeroPanel>
        <View className="flex-row items-center justify-between">
          <Text weight="extra" className="text-[13px] uppercase tracking-wider text-np-hero-accent">{t('Profile')}</Text>
          <HeroButton icon="info" label={t('About us')} onPress={() => router.push('/page/about')} />
        </View>
        <View className="items-center gap-3">
          <View className="h-[92px] w-[92px] items-center justify-center rounded-full border-2 border-np-hero-accent p-[3px]">
            <View className="h-full w-full items-center justify-center rounded-full bg-np-hero-accent">
              <Display size={38} className="text-[#0B1220]">{initial(user?.name)}</Display>
            </View>
          </View>
          <View className="items-center gap-0.5">
            <Display size={26} className="text-center text-np-on-hero">{user?.name ?? ''}</Display>
            {data?.cityName ? (
              <View className="flex-row items-center gap-1">
                <Icon name="map-pin" size={14} color="rgba(255,255,255,0.7)" />
                <Text className="text-[14px] text-white/70">{data.cityName}</Text>
              </View>
            ) : null}
          </View>
          {user?.muslim_since ? (
            <>
              <Pressable
                onPress={editDetails}
                accessibilityRole="button"
                accessibilityLabel={t('Edit my details')}
                className="min-h-[34px] flex-row items-center gap-1.5 rounded-full border border-np-hero-accent py-1 pl-3 pr-1.5"
              >
                <Icon name="moon" size={14} color={c.heroAccent} />
                <Text weight="bold" className="text-[13px] text-np-hero-accent">{t('Muslim since :date', { date: longDate(user.muslim_since, locale) })}</Text>
                <View className="h-6 w-6 items-center justify-center rounded-full bg-white/10">
                  <Icon name="pencil" size={12} color={c.heroAccent} />
                </View>
              </Pressable>
              <Text className="text-[13px] text-white/70">{t(':time in Islam', { time: timeInIslam(user.muslim_since) })}</Text>
            </>
          ) : null}
        </View>
      </HeroPanel>

      <View className="gap-4 px-5" style={{ marginTop: -HERO_OVERLAP }}>
        <NoorCard style={{ paddingVertical: 14, paddingHorizontal: 4, flexDirection: 'row' }}>
          {[
            { value: currentStreak(stats), label: t('Current streak') },
            { value: data?.lessonsDone ?? '…', label: t('Completed') },
            { value: data?.stars ?? '…', label: t('Stars') },
            { value: stats.gems_total, label: t('Gems') },
          ].map((stat, i) => (
            <View key={stat.label} className={`flex-1 items-center gap-0.5 px-1 ${i ? 'border-l border-np-border' : ''}`} accessible accessibilityLabel={`${stat.value} ${stat.label}`}>
              <Display size={22}>{String(stat.value)}</Display>
              <Text weight="bold" className="text-center text-[12.5px] leading-4 text-np-text-muted">{stat.label}</Text>
            </View>
          ))}
        </NoorCard>

        {data?.badges.length ? (
          <>
            <View className="flex-row items-baseline justify-between">
              <Display size={20}>{t('Badges')}</Display>
              <Text weight="bold" className="text-[13px] text-np-primary-text">{t(':current of :total', { current: data.earnedCount, total: data.badges.length })}</Text>
            </View>
            <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 12, paddingHorizontal: 4 }}>
              {data.badges.map((badge) => (
                <View key={badge.id} className="w-[76px] items-center gap-2" accessible accessibilityLabel={`${badge.name}${badge.earned ? '' : ', ' + t('Locked')}`}>
                  <View className={`h-[60px] w-[60px] items-center justify-center rounded-full ${badge.earned ? 'bg-np-accent-soft' : 'border border-dashed border-np-border-strong bg-np-surface-2'}`}>
                    <Icon name={badge.earned ? badge.icon || 'award' : 'lock'} size={badge.earned ? 26 : 22} color={badge.earned ? c.accentText : c.textFaint} />
                  </View>
                  <Text weight="bold" numberOfLines={2} className={`text-center text-xs leading-[15px] ${badge.earned ? '' : 'text-np-text-muted'}`}>{badge.name}</Text>
                </View>
              ))}
            </ScrollView>
          </>
        ) : null}

        {data?.course ? (
          <NoorCard onPress={() => router.push(`/path/${data.course!.path.id}`)} style={{ padding: 14, flexDirection: 'row', alignItems: 'center', gap: 14 }}>
            <View style={{ width: 64, height: 64, borderRadius: 16, overflow: 'hidden', backgroundColor: c.primarySoft }}>
              {data.course.path.cover_image_url ? <Picture src={data.course.path.cover_image_url} height={64} rounded={16} /> : null}
            </View>
            <View className="min-w-0 flex-1 gap-2">
              <Text weight="extra" className="text-[15px]">{data.course.path.title}</Text>
              <Track value={data.course.total ? data.course.done / data.course.total : 0} height={6} />
              <Text className="text-[12px] text-np-text-muted">
                {t('Level :number of :total', { number: Math.min(data.course.done + 1, data.course.total), total: data.course.total })}
                {data.levelTitle ? ' · ' + data.levelTitle : ''}
              </Text>
            </View>
            <Icon name="chevron-right" size={20} color={c.textMuted} />
          </NoorCard>
        ) : null}

        <Card className="gap-0 py-1">
          <Row icon="pencil" title={t('Edit my details')} onPress={editDetails} />
          <Row icon="users" title={t('Find a mentor')} onPress={() => router.push('/mentors')} />
          <Row icon="book-open" title={t('Guides')} onPress={() => router.push('/guides')} />
          <Row icon="search" title={t('Search')} onPress={() => router.push('/search')} />
          <Row icon="settings" title={t('Settings')} subtitle={t('Language, downloads, reminders, account')} onPress={() => router.push('/settings')} />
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

        <Pressable onPress={() => confirmSignOut(pending)} accessibilityRole="button" className="h-12 items-center justify-center rounded-2xl bg-np-danger-soft">
          <Text weight="bold" className="text-[14px] text-np-danger">{t('Log out')}</Text>
        </Pressable>
      </View>
    </ScrollView>
  );
}

/** First letter of the name (works for Ethiopic too). */
const initial = (name?: string | null) => Array.from(name?.trim() ?? '')[0] ?? '';
