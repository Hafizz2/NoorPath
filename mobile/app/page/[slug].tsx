import { useLocalSearchParams } from 'expo-router';
import { View } from 'react-native';

import { ArticleBlocks } from '@/components/ArticleBlocks';
import { Empty, Hero, Screen } from '@/components/ui';
import { getPages } from '@/content/repo';
import { useT } from '@/i18n';
import { useData } from '@/lib/useData';

/** Pages the team writes in the admin (About us…), kept on the phone. */
export default function PageScreen() {
  const t = useT();
  const { slug } = useLocalSearchParams<{ slug: string }>();
  const page = useData(async () => (await getPages()).find((p) => p.slug === slug) ?? null, [slug]);
  if (page === undefined) return null;
  return (
    <Screen padded={false}>
      <Hero back eyebrow="Rihla" title={page?.title ?? (slug === 'about' ? t('About us') : '')} />
      <View className="px-5">{page?.content.length ? <ArticleBlocks blocks={page.content} /> : <Empty icon="info" title={t('Coming soon')} />}</View>
    </Screen>
  );
}
