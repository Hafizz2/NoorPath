import { router } from 'expo-router';
import { useEffect, useState } from 'react';
import { RefreshControl, ScrollView, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

import { cachedPosts, myWaitingPosts, refreshPosts } from '@/community/posts';
import { Icon } from '@/components/Icon';
import { PostCard } from '@/components/PostCard';
import { Button, Card, Empty, Hero, OfflineNote, SyncChip, Text } from '@/components/ui';
import { useT } from '@/i18n';
import { useData } from '@/lib/useData';
import { useNetwork } from '@/net/network';
import { useTheme } from '@/theme/theme';

/** Stories from other learners. Readable offline (the newest ones are kept); sharing works offline too. */
export default function Community() {
  const t = useT();
  const { c } = useTheme();
  const insets = useSafeAreaInsets();
  const { online } = useNetwork();
  const posts = useData(cachedPosts);
  const waiting = useData(myWaitingPosts);
  const [refreshing, setRefreshing] = useState(false);

  const refresh = async () => {
    setRefreshing(true);
    await refreshPosts().catch(() => undefined);
    setRefreshing(false);
  };

  useEffect(() => {
    if (online) refreshPosts().catch(() => undefined);
  }, [online]);

  return (
    <ScrollView
      className="flex-1 bg-np-bg"
      contentContainerStyle={{ paddingBottom: insets.bottom + 32 }}
      refreshControl={<RefreshControl refreshing={refreshing} onRefresh={refresh} colors={[c.primary]} />}
    >
      <Hero eyebrow={t('Community')} title={t('Stories from the community')} subtitle={t('Read how others are finding their way, and share your own.')}>
        <Button title={t('Share your story')} icon="pencil" className="bg-np-hero-accent" onPress={() => router.push('/compose')} />
      </Hero>
      <View className="gap-3 px-5 pt-4">
        <SyncChip />
        <OfflineNote text={t('You are offline. These are the stories saved on your phone.')} />

        {waiting?.map((post, i) => (
          <Card key={`w${i}`} className="gap-2 border-dashed">
            <View className="flex-row items-center gap-1.5">
              <Icon name={post.state === 'unsent' ? 'cloud-off' : post.state === 'rejected' ? 'x' : 'clock'} size={14} color={c.textMuted} />
              <Text weight="bold" className="text-xs text-np-text-muted">
                {post.state === 'unsent' ? t('Waiting to be sent') : post.state === 'rejected' ? t('Not published') : t('Waiting for review')}
              </Text>
            </View>
            {post.title ? <Text weight="extra">{post.title}</Text> : null}
            <Text numberOfLines={3} className="text-[15px] leading-[22px] text-np-text-muted">{post.body}</Text>
          </Card>
        ))}

        {posts && !posts.length ? <Empty icon="users" title={online ? t('No stories yet') : t('No stories saved on this phone yet')} /> : null}
        {posts?.map((post) => <PostCard key={post.id} post={post} onPress={() => router.push(`/post/${post.id}`)} />)}
      </View>
    </ScrollView>
  );
}
