import { Alert, Pressable, View } from 'react-native';

import type { Post } from '@/content/types';
import { t, useT } from '@/i18n';
import { blockUser, likePost, report, type ReportReason } from '@/learner/actions';
import { userStore } from '@/learner/local';
import { useTheme } from '@/theme/theme';

import { Icon } from './Icon';
import { Picture } from './media';
import { Card, Text } from './ui';

const REASONS: { value: ReportReason; label: () => string }[] = [
  { value: 'spam', label: () => t('Spam') },
  { value: 'offensive', label: () => t('Offensive or hateful') },
  { value: 'harmful', label: () => t('Harmful or dangerous') },
  { value: 'false_info', label: () => t('False information') },
  { value: 'other', label: () => t('Something else') },
];

/** Report a post or reply to the moderators, or block its author (Google Play's rules for user content). */
export function moderationMenu(kind: 'post' | 'comment', id: number, author?: { id: number; name: string }) {
  const me = userStore.get();
  if (author && me && author.id === me.id) return;
  Alert.alert(t('What would you like to do?'), undefined, [
    {
      text: t('Report'),
      onPress: () =>
        Alert.alert(
          t('Why are you reporting this?'),
          undefined,
          [
            ...REASONS.map((reason) => ({
              text: reason.label(),
              onPress: () => {
                report(kind, id, reason.value);
                Alert.alert(t('Thank you. Our moderators will look at it.'));
              },
            })),
            { text: t('Cancel'), style: 'cancel' as const },
          ],
          { cancelable: true },
        ),
    },
    ...(author
      ? [
          {
            text: t('Block :name', { name: author.name }),
            style: 'destructive' as const,
            onPress: () =>
              Alert.alert(t('Block :name?', { name: author.name }), t('You will no longer see their stories and replies.'), [
                { text: t('Cancel'), style: 'cancel' as const },
                { text: t('Block'), style: 'destructive' as const, onPress: () => blockUser(author.id, true) },
              ]),
          },
        ]
      : []),
    { text: t('Cancel'), style: 'cancel' },
  ]);
}

export function PostCard({ post, onPress, full }: { post: Post; onPress?: () => void; full?: boolean }) {
  const tr = useT();
  const { c } = useTheme();
  const date = new Date(post.created_at).toLocaleDateString();
  return (
    <Card onPress={onPress} className="gap-3">
      <View className="flex-row items-center gap-2.5">
        <View className="h-9 w-9 items-center justify-center rounded-full bg-np-primary-soft">
          <Text weight="extra" className="text-np-primary-text">{(post.user?.name ?? '?').slice(0, 1).toUpperCase()}</Text>
        </View>
        <View className="flex-1">
          <Text weight="bold" className="text-[15px]">{post.user?.name ?? ''}</Text>
          <Text className="text-xs text-np-text-muted">{post.tag ? `${tr(post.tag)} · ${date}` : date}</Text>
        </View>
        <Pressable
          onPress={() => moderationMenu('post', post.id, post.user)}
          accessibilityRole="button"
          accessibilityLabel={tr('More options')}
          hitSlop={10}
          className="h-9 w-9 items-center justify-center"
        >
          <Text weight="extra" className="text-lg text-np-text-faint">⋯</Text>
        </Pressable>
      </View>
      {post.title ? <Text weight="extra" className="text-[17px]">{post.title}</Text> : null}
      <Text numberOfLines={full ? undefined : 5} className="text-[15px] leading-[23px] text-np-text-muted">{post.body}</Text>
      {post.image ? <Picture src={post.image} aspect={4 / 3} /> : null}
      <View className="flex-row items-center gap-4">
        <Pressable
          onPress={() => likePost(post.id, !post.liked_by_me)}
          accessibilityRole="button"
          accessibilityState={{ selected: !!post.liked_by_me }}
          accessibilityLabel={tr('Like')}
          className="flex-row items-center gap-1.5 py-1"
        >
          <Icon name={post.liked_by_me ? 'heart' : 'like-outline'} size={18} color={post.liked_by_me ? c.danger : c.textMuted} />
          <Text weight="bold" className="text-[13px] text-np-text-muted">{post.likes_count ?? 0}</Text>
        </Pressable>
        {post.comments_count !== undefined ? (
          <View className="flex-row items-center gap-1.5">
            <Icon name="comment" size={18} color={c.textMuted} />
            <Text weight="bold" className="text-[13px] text-np-text-muted">{post.comments_count}</Text>
          </View>
        ) : null}
      </View>
    </Card>
  );
}
