import { router } from 'expo-router';
import { View } from 'react-native';

import { Icon } from '@/components/Icon';
import { Card, Empty, Hero, ProgressBar, Screen, Text } from '@/components/ui';
import { useT } from '@/i18n';
import { pathsWithProgress } from '@/learner/selectors';
import { useData } from '@/lib/useData';
import { useTheme } from '@/theme/theme';

/** All journeys (courses), each with how far the learner has come. */
export default function Journeys() {
  const t = useT();
  const { c } = useTheme();
  const paths = useData(pathsWithProgress);

  return (
    <Screen padded={false}>
      <Hero eyebrow={t('Journey')} title={t('Your journeys')} subtitle={t('Short lessons, one calm step at a time.')} />
      <View className="gap-3 px-5">
        {paths && !paths.length ? <Empty icon="map" title={t('No lessons yet')} /> : null}
        {paths?.map(({ path, done, total }, i) => (
          <Card key={path.id} onPress={() => router.push(`/path/${path.id}`)} className="gap-3">
            <View className="flex-row items-center gap-3">
              <View className="h-11 w-11 items-center justify-center rounded-full bg-np-primary-soft">
                <Text weight="extra" className="text-np-primary-text">{i + 1}</Text>
              </View>
              <View className="flex-1 gap-0.5">
                <Text weight="extra" className="text-[17px]">{path.title}</Text>
                <Text className="text-[13px] text-np-text-muted">{t(':done of :total lessons', { done, total })}</Text>
              </View>
              {done === total && total > 0 ? <Icon name="check-circle" size={22} color={c.success} /> : <Icon name="chevron-right" size={18} color={c.textFaint} />}
            </View>
            <ProgressBar value={total ? done / total : 0} />
          </Card>
        ))}
      </View>
    </Screen>
  );
}
