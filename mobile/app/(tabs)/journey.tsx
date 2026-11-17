import { View } from 'react-native';

import { JourneyMap } from '@/components/JourneyMap';
import { Empty } from '@/components/ui';
import { getPath, getPaths } from '@/content/repo';
import { useT } from '@/i18n';
import { getProgress, statsStore, userStore } from '@/learner/local';
import { nextLesson } from '@/learner/selectors';
import { useData } from '@/lib/useData';

/** The Journey tab: the map of the journey the learner is on (as the web's /journey), not a list. */
export default function JourneyTab() {
  const t = useT();
  const user = userStore.use();
  const stats = statsStore.use();
  const data = useData(async () => {
    const next = await nextLesson();
    const path = next ? await getPath(next.pathId) : ((await getPaths()).at(-1) ?? null);
    return { path, progress: await getProgress() };
  });

  if (!data) return <View className="flex-1 bg-np-bg" />;
  if (!data.path) return <Empty icon="map" title={t('No lessons yet')} />;
  return <JourneyMap path={data.path} progress={data.progress} gems={stats.gems_total} initial={(user?.name ?? 'N').slice(0, 1).toUpperCase()} />;
}
