import { router, useLocalSearchParams } from 'expo-router';
import { useRef, useState } from 'react';
import { Pressable, ScrollView, View, type ScrollViewInstance } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

import { loadPost, unsentReplies } from '@/community/posts';
import { Icon } from '@/components/Icon';
import { Display, NoorCard, PrimaryButton } from '@/components/noor';
import { Avatar, moderationMenu, PostCard } from '@/components/PostCard';
import { Empty, Field, OfflineNote, Text } from '@/components/ui';
import { getFeatures } from '@/content/repo';
import { useT } from '@/i18n';
import { useKeyboardAware } from '@/lib/keyboard';
import { createComment } from '@/learner/actions';
import { getBlockedUserIds, userStore } from '@/learner/local';
import { useData } from '@/lib/useData';
import { useTheme } from '@/theme/theme';

/** One story (web: pages/community-show), with replies when they're switched on. */
export default function PostScreen() {
  const t = useT();
  const { c } = useTheme();
  const insets = useSafeAreaInsets();
  const scrollRef = useRef<ScrollViewInstance>(null);
  const keyboard = useKeyboardAware(scrollRef);
  const me = userStore.use();
  const { id } = useLocalSearchParams<{ id: string }>();
  const postId = Number(id);
  const data = useData(
    async () => ({ post: await loadPost(postId), features: await getFeatures(), unsent: await unsentReplies(postId), blocked: new Set(await getBlockedUserIds()) }),
    [postId],
  );
  const [reply, setReply] = useState('');

  return (
    <ScrollView
      ref={scrollRef}
      onScroll={keyboard.onScroll}
      scrollEventThrottle={16}
      className="flex-1 bg-np-bg"
      contentContainerStyle={{ padding: 20, paddingTop: insets.top + 20, paddingBottom: 40 + keyboard.bottomInset, gap: 18 }}
      keyboardShouldPersistTaps="handled"
    >
      <View className="flex-row items-center gap-3">
        <NoorCard radius={12} onPress={() => (router.canGoBack() ? router.back() : router.replace('/(tabs)/community'))} style={{ width: 44, height: 44, alignItems: 'center', justifyContent: 'center' }}>
          <Icon name="chevron-left" size={20} color={c.text} />
        </NoorCard>
        <Display size={22}>{t('Story')}</Display>
      </View>

      <OfflineNote text={t('You are offline. This is the copy saved on your phone.')} />

      {!data ? (
        <View className="h-40 rounded-2xl bg-np-surface-2" />
      ) : !data.post ? (
        <Empty icon="cloud-off" title={t('This story is not saved on your phone.')} />
      ) : (
        <>
          <PostCard post={data.post} full />
          {(data.post.comments ?? [])
            .filter((comment) => !comment.user || !data.blocked.has(comment.user.id))
            .map((comment) => (
              <NoorCard key={comment.id} style={{ padding: 14, flexDirection: 'row', gap: 12 }}>
                <Avatar userId={comment.user?.id ?? 0} name={comment.user?.name ?? ''} size={36} />
                <View className="min-w-0 flex-1 gap-1">
                  <Text weight="extra" className="text-[14px]">{comment.user?.name ?? ''}</Text>
                  <Text className="text-[15px] leading-[22px]">{comment.body}</Text>
                </View>
                <Pressable onPress={() => moderationMenu('comment', comment.id, comment.user)} hitSlop={10} accessibilityRole="button" accessibilityLabel={t('More options')}>
                  <Text weight="extra" className="text-np-text-faint">⋯</Text>
                </Pressable>
              </NoorCard>
            ))}
          {data.unsent.map((body, i) => (
            <NoorCard key={`u${i}`} style={{ padding: 14, flexDirection: 'row', gap: 12 }}>
              <Avatar userId={me?.id ?? 0} name={me?.name ?? ''} size={36} />
              <View className="min-w-0 flex-1 gap-1">
                <Text weight="extra" className="text-[14px]">{me?.name ?? ''}</Text>
                <Text className="text-[15px] leading-[22px]">{body}</Text>
              </View>
            </NoorCard>
          ))}
          {data.features.community_replies ? (
            <View className="gap-2">
              <Field label={t('Write a reply')} value={reply} onChangeText={setReply} multiline maxLength={2000} />
              <PrimaryButton
                title={t('Send')}
                icon="send"
                disabled={!reply.trim()}
                onPress={async () => {
                  await createComment(postId, reply);
                  setReply('');
                }}
              />
            </View>
          ) : null}
        </>
      )}
    </ScrollView>
  );
}
