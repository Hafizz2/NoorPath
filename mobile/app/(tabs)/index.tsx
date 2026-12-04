import { router } from 'expo-router';
import { Pressable, RefreshControl, ScrollView, View } from 'react-native';

import { Icon } from '@/components/Icon';
import { Picture } from '@/components/media';
import { Display, Eyebrow, HERO_OVERLAP, HeroButton, HeroChip, HeroPanel, NAV_SPACE, NoorCard, PillLink, Tile, Track, useCardShadow } from '@/components/noor';
import { Text } from '@/components/ui';
import { todaysReminder } from '@/content/reminders';
import { getAnnouncements, getGuides, getLesson } from '@/content/repo';
import { useT } from '@/i18n';
import { currentStreak, featuresStore, noticesStore, statsStore, userStore } from '@/learner/local';
import { nextLesson, pathsWithProgress } from '@/learner/selectors';
import { useData } from '@/lib/useData';
import { useSyncRefresh } from '@/sync/engine';
import { useTheme } from '@/theme/theme';

/** Home — the web app's home page (resources/views/pages/home.blade.php). */
export default function Home() {
  const t = useT();
  const { c } = useTheme();
  const refresh = useSyncRefresh();
  const shadow = useCardShadow();
  const user = userStore.use();
  const stats = statsStore.use();
  const features = featuresStore.use();
  const unread = noticesStore.use().filter((n) => !n.read).length;
  const next = useData(async () => {
    const lesson = await nextLesson();
    return lesson ? { ...lesson, cover: (await getLesson(lesson.id))?.cover_image_url ?? null } : null;
  });
  const paths = useData(pathsWithProgress);
  const guides = useData(async () => {
    const all = await getGuides();
    return [...all.filter((g) => g.is_featured), ...all.filter((g) => !g.is_featured)].slice(0, 8);
  });
  const announcements = useData(getAnnouncements);
  const reminder = useData(todaysReminder);

  const actions = [
    { label: t('Courses'), icon: 'graduation-cap', go: () => router.push('/courses') },
    { label: t('Daily'), icon: 'square-check', go: () => router.push('/(tabs)/daily') },
    { label: t('Guides'), icon: 'book-open', go: () => router.push('/guides') },
    // Mentors only while switched on in the admin; otherwise Search keeps the row of four.
    features.mentors
      ? { label: t('Mentors'), icon: 'message-circle', go: () => router.push('/mentors') }
      : { label: t('Search'), icon: 'search', go: () => router.push('/search') },
  ];

  return (
    <ScrollView className="flex-1 bg-np-bg" contentContainerStyle={{ paddingBottom: NAV_SPACE }} refreshControl={<RefreshControl {...refresh} colors={[c.primary]} progressViewOffset={8} />}>
      <HeroPanel>
        <View className="flex-row items-center gap-3">
          <Pressable
            onPress={() => router.push('/(tabs)/profile')}
            accessibilityRole="button"
            accessibilityLabel={t('Profile')}
            className="h-11 w-11 items-center justify-center rounded-full bg-np-hero-accent"
          >
            <Text weight="extra" className="text-[17px] text-[#061B1C]">{(user?.name ?? '?').slice(0, 1).toUpperCase()}</Text>
          </Pressable>
          <View className="min-w-0 flex-1">
            <Text weight="bold" className="text-[13px] text-np-hero-accent">{t('Assalamu alaikum')}</Text>
            <Display size={20} numberOfLines={1} className="text-np-on-hero">{user?.name ?? ''}</Display>
          </View>
          <HeroChip icon="flame">{currentStreak(stats)}</HeroChip>
          <View>
            <HeroButton icon="bell" iconSize={20} label={unread ? t(':count new notifications', { count: unread }) : t('Notifications')} onPress={() => router.push('/inbox')} />
            {unread ? (
              <View pointerEvents="none" className="absolute -right-0.5 -top-0.5 h-5 min-w-5 items-center justify-center rounded-full border-2 border-np-hero bg-np-danger px-1">
                <Text weight="extra" className="text-[10px] text-white">{unread > 9 ? '9+' : unread}</Text>
              </View>
            ) : null}
          </View>
        </View>
        <Text weight="display" style={{ fontSize: 30, lineHeight: 36 }} className="text-np-on-hero">
          {t('Your journey,')}
          {'\n'}
          <Text weight="display" style={{ fontSize: 30, lineHeight: 36 }} className="text-np-hero-accent">{t('one step at a time.')}</Text>
        </Text>
      </HeroPanel>

      <View className="gap-[18px] px-5" style={{ marginTop: -HERO_OVERLAP }}>
        {next ? (
          <NoorCard onPress={() => router.push(`/lesson/${next.id}`)} style={{ padding: 14, gap: 14 }}>
            <View className="flex-row items-center gap-3.5">
              {next.cover ? (
                <View style={{ width: 76, height: 76 }}>
                  <Picture src={next.cover} height={76} rounded={12} />
                </View>
              ) : (
                <Tile icon="book-open" size={76} radius={12} />
              )}
              <View className="min-w-0 flex-1 gap-1">
                <Eyebrow size={12}>{next.started ? t('Last stopped') : t('Start here')}</Eyebrow>
                <Display size={19}>{next.title}</Display>
                <Text numberOfLines={1} className="text-[13px] text-np-text-muted">{`${next.pathTitle} · ${next.position} / ${next.total}`}</Text>
              </View>
              <View className="h-12 w-12 items-center justify-center rounded-full bg-np-primary" accessibilityLabel={next.started ? t('Continue where you stopped') : t('Start your first lesson')}>
                <Icon name="play" size={18} color={c.onPrimary} />
              </View>
            </View>
            <Track value={next.position / Math.max(1, next.total)} height={6} />
          </NoorCard>
        ) : next === null ? (
          <NoorCard style={{ padding: 20, alignItems: 'center' }}>
            <View className="mb-2 h-10 w-10 items-center justify-center rounded-full bg-np-success-soft">
              <Icon name="check-circle" size={20} color={c.success} />
            </View>
            <Text weight="bold">{t("You've completed every lesson!")}</Text>
            <Text className="mt-1 text-[13px] text-np-text-muted">{t('Check back soon for new chapters.')}</Text>
          </NoorCard>
        ) : (
          <View className="h-[128px] rounded-2xl bg-np-surface-2" />
        )}

        {/* Today's reminder: one short lesson piece a day (server: DailyReminders) */}
        {reminder ? (
          <NoorCard onPress={() => router.push(`/lesson/${reminder.lesson_id}`)} style={{ padding: 16, gap: 10 }}>
            <View className="flex-row items-center gap-2">
              <View className="h-8 w-8 items-center justify-center rounded-[10px]" style={{ backgroundColor: c.accentSoft }}>
                <Icon name="heart" size={16} color={c.accent} />
              </View>
              <Eyebrow size={12}>{t("Today's reminder")}</Eyebrow>
            </View>
            <Display size={18}>{reminder.title}</Display>
            <Text numberOfLines={5} className="text-[14.5px] leading-[23px] text-np-text-muted">{reminder.text}</Text>
            {reminder.action ? (
              <View className="gap-1 rounded-xl bg-np-surface-2 px-3 py-2.5">
                <Text weight="extra" className="text-[12px] text-np-primary-text">{t('Try it today')}</Text>
                <Text className="text-[13.5px] leading-[20px]">{reminder.action}</Text>
              </View>
            ) : null}
            <View className="flex-row items-center justify-between gap-2">
              <Text numberOfLines={1} className="min-w-0 flex-1 text-[13px] text-np-text-muted">{reminder.path_title}</Text>
              <View className="flex-row items-center gap-1">
                <Text weight="extra" className="text-[13px] text-np-primary-text">{t('Read the lesson')}</Text>
                <Icon name="chevron-right" size={14} color={c.primaryText} />
              </View>
            </View>
          </NoorCard>
        ) : null}

        {/* Quick actions */}
        <View className="flex-row" accessibilityLabel={t('Quick actions')}>
          {actions.map((a) => (
            <Pressable key={a.label} onPress={a.go} accessibilityRole="button" className="flex-1 items-center gap-1.5">
              <View className="h-14 w-14 items-center justify-center border border-np-border bg-np-surface" style={[{ borderRadius: 16 }, shadow]}>
                <Icon name={a.icon} size={24} color={c.accent} />
              </View>
              <Text weight="bold" numberOfLines={2} className="text-center text-[12.5px] leading-[15px]">{a.label}</Text>
            </Pressable>
          ))}
        </View>

        <View className="flex-row items-center justify-between">
          <Display size={20}>{t('Your courses')}</Display>
          <PillLink label={t('See all')} onPress={() => router.push('/courses')} />
        </View>
        <ScrollView horizontal showsHorizontalScrollIndicator={false} style={{ marginRight: -20 }} contentContainerStyle={{ gap: 12, paddingRight: 20, paddingBottom: 6 }}>
          {(paths ?? []).map(({ path, done, total }) => (
            <NoorCard key={path.id} onPress={() => router.push(`/path/${path.id}`)} style={{ width: 156, overflow: 'hidden' }}>
              <CoverOrPlaceholder src={path.cover_image_url} width={156} height={96} />
              <View style={{ padding: 12, gap: 8 }}>
                <Text weight="bold" numberOfLines={2} className="text-[15px] leading-[18px]">{path.title}</Text>
                <Track value={total ? done / total : 0} height={6} />
                <Text className="text-[12px] text-np-text-muted">{t(':done / :total lessons', { done, total })}</Text>
              </View>
            </NoorCard>
          ))}
        </ScrollView>

        {guides?.length ? (
          <>
            <View className="flex-row items-center justify-between">
              <Display size={20}>{t('Guides')}</Display>
              <PillLink label={t('See all')} onPress={() => router.push('/guides')} />
            </View>
            <ScrollView horizontal showsHorizontalScrollIndicator={false} style={{ marginRight: -20 }} contentContainerStyle={{ gap: 12, paddingRight: 20, paddingBottom: 6 }}>
              {guides.map((g) => (
                <NoorCard key={g.slug} onPress={() => router.push(`/guide/${g.slug}`)} style={{ width: 200, overflow: 'hidden' }}>
                  <CoverOrPlaceholder src={g.cover_image_url} width={200} height={96} />
                  <View style={{ padding: 12, gap: 4 }}>
                    <Text weight="extra" numberOfLines={1} className="text-[10.5px] uppercase tracking-[0.8px] text-np-primary-text">
                      {g.category_label + (g.step_count ? ' · ' + t(':count steps', { count: g.step_count }) : '')}
                    </Text>
                    <Text weight="extra" numberOfLines={2} className="text-[15px] leading-[19px]">{g.title}</Text>
                  </View>
                </NoorCard>
              ))}
            </ScrollView>
          </>
        ) : null}

        {announcements?.length ? (
          <>
            <Display size={20}>{t('Announcements')}</Display>
            <ScrollView horizontal showsHorizontalScrollIndicator={false} style={{ marginRight: -20 }} contentContainerStyle={{ gap: 12, paddingRight: 20, paddingBottom: 6 }}>
              {announcements.map((a) => (
                <NoorCard key={a.id} style={{ width: 240, overflow: 'hidden' }}>
                  <View>
                    <CoverOrPlaceholder src={a.image} width={240} height={110} />
                    <View className="absolute left-2.5 top-2.5 h-6 flex-row items-center gap-1 rounded-full px-2.5" style={{ backgroundColor: 'rgba(6,27,28,0.55)' }}>
                      <Icon name="megaphone" size={12} color="#FFFFFF" />
                      <Text weight="extra" className="text-[10.5px] uppercase tracking-[0.5px] text-white">{t('Announcement')}</Text>
                    </View>
                  </View>
                  <View style={{ padding: 12, gap: 6 }}>
                    <Text weight="extra" className="text-[14px] leading-[18px]">{a.title}</Text>
                    {a.caption ? <Text numberOfLines={3} className="text-[12.5px] leading-[18px] text-np-text-muted">{a.caption}</Text> : null}
                  </View>
                </NoorCard>
              ))}
            </ScrollView>
          </>
        ) : null}
      </View>
    </ScrollView>
  );
}

/** A cover picture, or the web's soft navy-to-gold placeholder. */
export function CoverOrPlaceholder({ src, width, height }: { src: string | null | undefined; width: number; height: number }) {
  const { c } = useTheme();
  if (src) {
    return (
      <View style={{ width, height }}>
        <Picture src={src} height={height} rounded={0} />
      </View>
    );
  }
  return <View style={{ width, height, backgroundColor: c.primarySoft, borderBottomWidth: 0 }}><View style={{ flex: 1, backgroundColor: c.accentSoft, opacity: 0.55 }} /></View>;
}
