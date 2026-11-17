import { router, useLocalSearchParams } from 'expo-router';
import { ScrollView, View } from 'react-native';

import { ArticleBlocks } from '@/components/ArticleBlocks';
import { FloatingBack } from '@/components/FloatingBack';
import { Picture } from '@/components/media';
import { Display, Eyebrow, HeroPanel, SecondaryButton, useCardShadow } from '@/components/noor';
import { Empty, Text } from '@/components/ui';
import { getGuide } from '@/content/repo';
import { useT } from '@/i18n';
import { useData } from '@/lib/useData';

/** One guide (web: pages/guide-show). */
export default function GuideScreen() {
  const t = useT();
  const shadow = useCardShadow();
  const { slug } = useLocalSearchParams<{ slug: string }>();
  const guide = useData(() => getGuide(String(slug)), [slug]);
  const back = () => (router.canGoBack() ? router.back() : router.replace('/guides'));

  if (guide === undefined) return <View className="flex-1 bg-np-bg" />;
  if (!guide) {
    return (
      <View className="flex-1 bg-np-bg pt-24">
        <FloatingBack onPress={back} />
        <Empty icon="book-open" title={t('Not found.')} />
      </View>
    );
  }

  const hasHero = guide.content.some((b) => b.type === 'hero');
  return (
    <View className="flex-1 bg-np-bg">
      <ScrollView contentContainerStyle={{ paddingBottom: 60 }}>
        <HeroPanel variant={hasHero ? 'joined' : guide.cover_image_url ? 'overlap' : 'flat'} bleed={22}>
          <View className="flex-row items-center gap-2.5" style={{ minHeight: 44 }}>
            <View style={{ width: 44, height: 44 }} />
            <View className="min-w-0 flex-1">
              <Eyebrow onHero>{guide.category_label + (guide.step_count ? ' · ' + t(':count steps', { count: guide.step_count }) : '')}</Eyebrow>
            </View>
          </View>
          {!hasHero ? (
            <View className="gap-2">
              <Display size={30} className="text-np-on-hero">{guide.title}</Display>
              {guide.summary ? <Text className="text-[15px] leading-[22px] text-white/70">{guide.summary}</Text> : null}
            </View>
          ) : null}
        </HeroPanel>

        <View className="gap-[22px] px-[22px]" style={{ marginTop: !hasHero && guide.cover_image_url ? -56 : hasHero ? 0 : 22 }}>
          {guide.cover_image_url && !hasHero ? (
            <View className="overflow-hidden border border-np-border" style={[{ borderRadius: 16, height: 200 }, shadow]}>
              <Picture src={guide.cover_image_url} height={200} rounded={16} />
            </View>
          ) : null}
          <ArticleBlocks blocks={guide.content} cover={guide.cover_image_url} />
          <SecondaryButton title={t('More guides')} onPress={() => router.replace('/guides')} style={{ marginTop: 8 }} />
        </View>
      </ScrollView>
      <FloatingBack onPress={back} label={t('Back to guides')} />
    </View>
  );
}
