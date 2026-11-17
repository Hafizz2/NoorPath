import { router } from 'expo-router';
import { useState } from 'react';
import { ScrollView, View } from 'react-native';

import { Icon } from '@/components/Icon';
import { Picture } from '@/components/media';
import { Display, HeroButton, HeroPanel, NoorCard } from '@/components/noor';
import { Text } from '@/components/ui';
import { getGuideCategories, getGuides } from '@/content/repo';
import { useT } from '@/i18n';
import { useData } from '@/lib/useData';
import { useTheme } from '@/theme/theme';

/** Guides (web: pages/guides-index): category chips and the list. */
export default function Guides() {
  const t = useT();
  const { c } = useTheme();
  const [category, setCategory] = useState('');
  const data = useData(async () => ({ guides: await getGuides(), categories: await getGuideCategories() }));
  const used = (data?.categories ?? []).filter((cat) => data?.guides.some((g) => g.category === cat.key));
  const shown = (data?.guides ?? []).filter((g) => !category || g.category === category);

  const chip = (key: string, label: string) =>
    category === key ? (
      <View key={key || 'all'} className="h-9 justify-center rounded-full bg-np-primary px-4">
        <Text weight="bold" className="text-[14px] text-np-on-primary">{label}</Text>
      </View>
    ) : (
      <NoorCard key={key || 'all'} radius={999} onPress={() => setCategory(key)} style={{ height: 36, paddingHorizontal: 16, justifyContent: 'center' }}>
        <Text weight="bold" className="text-[14px]">{label}</Text>
      </NoorCard>
    );

  return (
    <ScrollView className="flex-1 bg-np-bg" contentContainerStyle={{ paddingBottom: 40 }}>
      <HeroPanel variant="flat">
        <View className="flex-row items-center">
          <HeroButton icon="chevron-left" label={t('Back to home')} onPress={() => (router.canGoBack() ? router.back() : router.replace('/(tabs)'))} />
        </View>
        <View className="gap-1.5">
          <Display size={30} className="text-np-on-hero">{t('Guides')}</Display>
          <Text className="text-[15px] leading-[22px] text-white/70">{t('Step-by-step how-tos, whenever you need them.')}</Text>
        </View>
      </HeroPanel>

      <View className="gap-[18px] pt-[18px]">
        {used.length ? (
          <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 8, paddingHorizontal: 20 }}>
            {chip('', t('All'))}
            {used.map((cat) => chip(cat.key, cat.label))}
          </ScrollView>
        ) : null}

        <View className="gap-3 px-5">
          {data && !shown.length ? (
            <NoorCard style={{ padding: 22, alignItems: 'center' }}>
              <Text className="text-center text-np-text-muted">{t('No guides here yet — check back soon.')}</Text>
            </NoorCard>
          ) : null}
          {shown.map((g) => (
            <NoorCard key={g.slug} onPress={() => router.push(`/guide/${g.slug}`)} style={{ padding: 12, flexDirection: 'row', alignItems: 'center', gap: 14 }}>
              <View style={{ width: 72, height: 72, borderRadius: 16, overflow: 'hidden', backgroundColor: c.primarySoft, alignItems: 'center', justifyContent: 'center' }}>
                {g.cover_image_url ? <Picture src={g.cover_image_url} height={72} rounded={16} /> : <Icon name="book-open" size={28} color={c.text} />}
              </View>
              <View className="min-w-0 flex-1 gap-1">
                <Text weight="extra" numberOfLines={1} className="text-[11px] uppercase tracking-[1px] text-np-primary-text">
                  {g.category_label + (g.step_count ? ' · ' + t(':count steps', { count: g.step_count }) : '')}
                </Text>
                <Text weight="extra" className="text-[16px]">{g.title}</Text>
                {g.summary ? <Text numberOfLines={1} className="text-[13px] text-np-text-muted">{g.summary}</Text> : null}
              </View>
              <Icon name="chevron-right" size={20} color={c.textMuted} />
            </NoorCard>
          ))}
        </View>
      </View>
    </ScrollView>
  );
}
