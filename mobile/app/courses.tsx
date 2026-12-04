import { router } from 'expo-router';
import { ScrollView, View } from 'react-native';

import { StaticBottomNav } from '@/components/BottomNav';
import { Icon } from '@/components/Icon';
import { Picture } from '@/components/media';
import { Display, HERO_OVERLAP, HeroButton, HeroPanel, NAV_SPACE, NoorCard, Track } from '@/components/noor';
import { Text } from '@/components/ui';
import { useT } from '@/i18n';
import { pathsWithProgress } from '@/learner/selectors';
import { useData } from '@/lib/useData';
import { useTheme } from '@/theme/theme';

/** All journeys (web: pages/courses-index). */
export default function Courses() {
  const t = useT();
  const { c } = useTheme();
  const paths = useData(pathsWithProgress);

  return (
    <View className="flex-1 bg-np-bg">
    <ScrollView className="flex-1 bg-np-bg" contentContainerStyle={{ paddingBottom: NAV_SPACE }}>
      <HeroPanel>
        <View className="flex-row items-center gap-2.5">
          <HeroButton icon="chevron-left" label={t('Back to home')} onPress={() => (router.canGoBack() ? router.back() : router.replace('/(tabs)'))} />
        </View>
        <Display size={30} className="text-np-on-hero">{t('Your courses')}</Display>
      </HeroPanel>
      <View className="gap-3 px-5" style={{ marginTop: -HERO_OVERLAP }}>
        {(paths ?? []).map(({ path, done, total }) => (
          <NoorCard key={path.id} onPress={() => router.push(`/path/${path.id}`)} style={{ padding: 12, flexDirection: 'row', alignItems: 'center', gap: 14, overflow: 'hidden' }}>
            <View style={{ width: 72, height: 72, borderRadius: 16, overflow: 'hidden', backgroundColor: c.primarySoft }}>
              {path.cover_image_url ? <Picture src={path.cover_image_url} height={72} rounded={16} /> : <View style={{ flex: 1, backgroundColor: c.accentSoft, opacity: 0.55 }} />}
            </View>
            <View className="min-w-0 flex-1 gap-2">
              <Text weight="extra" className="text-[16px]">{path.title}</Text>
              <Track value={total ? done / total : 0} height={6} />
              <Text className="text-[12px] text-np-text-muted">{t(':done / :total lessons', { done, total })}</Text>
            </View>
            <Icon name="chevron-right" size={20} color={c.textMuted} />
          </NoorCard>
        ))}
      </View>
    </ScrollView>
    <StaticBottomNav active="journey" />
    </View>
  );
}
