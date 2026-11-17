import { router } from 'expo-router';
import { View } from 'react-native';

import { Icon } from '@/components/Icon';
import { Card, Empty, Hero, IconTile, Screen, SectionTitle, Text } from '@/components/ui';
import { getGuideCategories, getGuides } from '@/content/repo';
import { useT } from '@/i18n';
import { useData } from '@/lib/useData';
import { useTheme } from '@/theme/theme';

/** Practical guides (wudu, salat, adhkar…), grouped by category. */
export default function Guides() {
  const t = useT();
  const { c } = useTheme();
  const data = useData(async () => ({ guides: await getGuides(), categories: await getGuideCategories() }));
  if (!data) return null;
  const groups = data.categories.map((cat) => ({ ...cat, guides: data.guides.filter((g) => g.category === cat.key) })).filter((g) => g.guides.length);

  return (
    <Screen padded={false}>
      <Hero back eyebrow={t('Guides')} title={t('Step-by-step guides')} />
      <View className="gap-3 px-5">
        {!data.guides.length ? <Empty icon="book-open" title={t('Coming soon')} /> : null}
        {groups.map((group) => (
          <View key={group.key} className="gap-2.5">
            <SectionTitle>{group.label}</SectionTitle>
            {group.guides.map((guide) => (
              <Card key={guide.slug} onPress={() => router.push(`/guide/${guide.slug}`)} className="flex-row items-center gap-3">
                <IconTile name="book-open" tone="accent" />
                <View className="flex-1 gap-0.5">
                  <Text weight="bold">{guide.title}</Text>
                  {guide.step_count ? <Text className="text-[13px] text-np-text-muted">{t(':count steps', { count: guide.step_count })}</Text> : null}
                </View>
                <Icon name="chevron-right" size={18} color={c.textFaint} />
              </Card>
            ))}
          </View>
        ))}
      </View>
    </Screen>
  );
}
