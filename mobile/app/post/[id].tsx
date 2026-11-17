import { useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { Pressable, View } from 'react-native';

import { loadPost, unsentReplies } from '@/community/posts';
import { Icon } from '@/components/Icon';
import { moderationMenu, PostCard } from '@/components/PostCard';
import { Button, Empty, Field, Hero, OfflineNote, Screen, Text } from '@/components/ui';
import { getFeatures } from '@/content/repo';
import { useT } from '@/i18n';
import { createComment } from '@/learner/actions';
import { getBlockedUserIds } from '@/learner/local';
import { useData } from '@/lib/useData';
import { useTheme } from '@/theme/theme';

/** A story with its replies. Replying works offline (sent later) when replies are switched on. */
export default function PostScreen() {
  const t = useT();
  const { c } = useTheme();
  const { id } = useLocalSearchParams<{ id: string }>();
  const postId = Number(id);
  const data = useData(
    async () => ({ post: await loadPost(postId), features: await getFeatures(), unsent: await unsentReplies(postId), blocked: new Set(await getBlockedUserIds()) }),
    [postId],
  );
  const [reply, setReply] = useState('');

  if (!data) return null;
  const { post, features, unsent, blocked } = data;

  return (
    <Screen padded={false}>
      <Hero back title={t('Story')} />
      <View className="gap-4 px-5">
        <OfflineNote text={t('You are offline. This is the copy saved on your phone.')} />
        {!post ? (
          <Empty icon="cloud-off" title={t('This story is not saved on your phone.')} />
        ) : (
          <>
            <PostCard post={post} full />
            {(post.comments ?? [])
              .filter((comment) => !comment.user || !blocked.has(comment.user.id))
              .map((comment) => (
                <View key={comment.id} className="flex-row gap-3 rounded-2xl bg-np-surface p-3">
                  <View className="flex-1 gap-1">
                    <Text weight="bold" className="text-sm">{comment.user?.name ?? ''}</Text>
                    <Text className="text-[15px] leading-[22px] text-np-text-muted">{comment.body}</Text>
                  </View>
                  <Pressable onPress={() => moderationMenu('comment', comment.id, comment.user)} hitSlop={10} accessibilityRole="button" accessibilityLabel={t('More options')}>
                    <Text weight="extra" className="text-np-text-faint">⋯</Text>
                  </Pressable>
                </View>
              ))}
            {unsent.map((body, i) => (
              <View key={`u${i}`} className="gap-1 rounded-2xl border border-dashed border-np-border p-3">
                <View className="flex-row items-center gap-1.5">
                  <Icon name="cloud-off" size={13} color={c.textMuted} />
                  <Text weight="bold" className="text-xs text-np-text-muted">{t('Waiting to be sent')}</Text>
                </View>
                <Text className="text-[15px] text-np-text-muted">{body}</Text>
              </View>
            ))}
            {features.community_replies ? (
              <View className="gap-2">
                <Field label={t('Write a reply')} value={reply} onChangeText={setReply} multiline maxLength={2000} />
                <Button
                  title={t('Send')}
                  icon="send"
                  disabled={!reply.trim()}
                  onPress={async () => {
                    await createComment(post.id, reply);
                    setReply('');
                  }}
                />
              </View>
            ) : null}
          </>
        )}
      </View>
    </Screen>
  );
}
