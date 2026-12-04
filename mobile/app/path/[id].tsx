import { useLocalSearchParams } from 'expo-router';
import { View } from 'react-native';

import { StaticBottomNav } from '@/components/BottomNav';
import { JourneyMap } from '@/components/JourneyMap';
import { Empty } from '@/components/ui';
import { getPath } from '@/content/repo';
import { useT } from '@/i18n';
import { getProgress, statsStore, userStore } from '@/learner/local';
import { useData } from '@/lib/useData';

/** One journey's map, opened from Courses or Home. */
export default function PathScreen() {
  const t = useT();
  const { id } = useLocalSearchParams<{ id: string }>();
  const user = userStore.use();
  const stats = statsStore.use();
  const data = useData(async () => ({ path: await getPath(Number(id)), progress: await getProgress() }), [id]);

  if (!data) return <View className="flex-1 bg-np-bg" />;
  if (!data.path) return <Empty icon="map" title={t('Not found.')} />;
  return (
    <View className="flex-1">
      <JourneyMap back path={data.path} progress={data.progress} gems={stats.gems_total} initial={(user?.name ?? 'N').slice(0, 1).toUpperCase()} />
      <StaticBottomNav active="journey" />
    </View>
  );
}
