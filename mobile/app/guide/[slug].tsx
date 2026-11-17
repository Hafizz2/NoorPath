import { useLocalSearchParams } from 'expo-router';
import { View } from 'react-native';

import { ArticleBlocks } from '@/components/ArticleBlocks';
import { Hero, Screen } from '@/components/ui';
import { getGuide } from '@/content/repo';
import { useT } from '@/i18n';
import { useData } from '@/lib/useData';

export default function GuideScreen() {
  const t = useT();
  const { slug } = useLocalSearchParams<{ slug: string }>();
  const guide = useData(() => getGuide(String(slug)), [slug]);
  if (guide === undefined) return null;
  const hasHero = guide?.content[0]?.type === 'hero';
  return (
    <Screen padded={false}>
      <Hero back eyebrow={guide?.category_label ?? t('Guides')} title={guide ? (hasHero ? '' : guide.title) : t('Not found.')} subtitle={hasHero ? null : guide?.summary} />
      {guide ? (
        <View className="px-5">
          <ArticleBlocks blocks={guide.content} cover={guide.cover_image_url} />
        </View>
      ) : null}
    </Screen>
  );
}
