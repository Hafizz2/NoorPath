import { useState } from 'react';
import { Alert, Animated, Easing, Pressable, Share, View } from 'react-native';

import { SITE_URL } from '@/config';
import type { Post } from '@/content/types';
import { t, useT } from '@/i18n';
import { blockUser, likePost, report, type ReportReason } from '@/learner/actions';
import { userStore } from '@/learner/local';
import { useTheme } from '@/theme/theme';

import { Icon } from './Icon';
import { Picture } from './media';
import { NoorCard } from './noor';
import { Text } from './ui';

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

/** "Muslim since 2024 · 3h" (web: postMeta). */
export function postMeta(post: Post): string {
  const since = post.user?.muslim_since ? new Date(post.user.muslim_since).getFullYear() : null;
  const seconds = Math.floor((Date.now() - new Date(post.created_at).getTime()) / 1000);
  const ago =
    seconds < 60 ? t('now') : seconds < 3600 ? t(':countm', { count: Math.floor(seconds / 60) }) : seconds < 86400 ? t(':counth', { count: Math.floor(seconds / 3600) }) : t(':countd', { count: Math.floor(seconds / 86400) });
  if (post.user?.born_muslim) return `${t('Muslim since birth')} · ${ago}`;
  return since ? `${t('Muslim since :year', { year: since })} · ${ago}` : ago;
}

/** The round initial avatar, coloured by the person (web: avatarGradient). */
export function Avatar({ userId, name, size = 44 }: { userId: number; name: string; size?: number }) {
  const { c } = useTheme();
  const palette = [
    [c.primarySoft, c.primaryText],
    [c.gem, '#FFFFFF'],
    [c.accentText, '#FFFFFF'],
    [c.primarySoft, c.primaryText],
  ][userId % 4];
  return (
    <View style={{ width: size, height: size, borderRadius: size / 2, backgroundColor: palette[0], alignItems: 'center', justifyContent: 'center' }}>
      <Text weight="extra" style={{ fontSize: size * 0.39, color: palette[1] }}>{(name || '?').charAt(0)}</Text>
    </View>
  );
}

/** A story card (web: community-index article). */
export function PostCard({ post, onPress, full }: { post: Post; onPress?: () => void; full?: boolean }) {
  const tr = useT();
  const { c } = useTheme();
  const share = () => Share.share({ message: `${SITE_URL}/app/community/${post.id}` }).catch(() => undefined);

  return (
    <NoorCard onPress={onPress} style={{ padding: 16, gap: 12 }}>
      <View className="flex-row items-center gap-3">
        <Avatar userId={post.user?.id ?? 0} name={post.user?.name ?? ''} />
        <View className="min-w-0 flex-1">
          <Text weight="extra" className="text-[15px]">{post.user?.name ?? ''}</Text>
          <Text className="text-[12px] text-np-text-muted">{postMeta(post)}</Text>
        </View>
        {post.tag ? (
          <View className="h-[26px] justify-center rounded-full border border-np-accent bg-np-accent-soft px-2.5">
            <Text weight="bold" className="text-[12px] text-np-primary-text">{tr(post.tag)}</Text>
          </View>
        ) : null}
      </View>
      {post.title ? <Text weight="extra" className="text-[16px]">{post.title}</Text> : null}
      <Text numberOfLines={full ? undefined : 6} className="text-[15px] leading-[22px]">{post.body}</Text>
      {!full && onPress && (post.body.length > 320 || post.body.split('\n').length > 6) ? (
        <Text weight="bold" className="text-[14px] text-np-primary-text">{tr('Read more')}</Text>
      ) : null}
      {post.image ? <Picture src={post.image} height={full ? 180 : 150} rounded={16} /> : null}
      <View className="flex-row items-center gap-2 border-t border-np-border pt-2.5">
        <LikeButton post={post} />
        <View className="flex-1" />
        <Pressable onPress={share} accessibilityRole="button" accessibilityLabel={tr('Share')} className="h-10 w-10 items-center justify-center rounded-xl bg-np-surface-2">
          <Icon name="share" size={18} color={c.text} />
        </Pressable>
        <Pressable
          onPress={() => moderationMenu('post', post.id, post.user)}
          accessibilityRole="button"
          accessibilityLabel={tr('More options')}
          className="h-10 w-10 items-center justify-center rounded-xl bg-np-surface-2"
        >
          <Text weight="extra" className="text-[18px] leading-[20px] text-np-text-muted">⋯</Text>
        </Pressable>
      </View>
    </NoorCard>
  );
}

/**
 * The heart: fills and counts at once on tap (saved in the background, offline
 * too), with a small "pop". Follows the saved value when it changes.
 */
function LikeButton({ post }: { post: Post }) {
  const tr = useT();
  const { c } = useTheme();
  const [liked, setLiked] = useState(!!post.liked_by_me);
  const [count, setCount] = useState(post.likes_count ?? 0);
  const [scale] = useState(() => new Animated.Value(1));

  // The saved value changed (a sync, another screen): show it.
  const [saved, setSaved] = useState({ liked: !!post.liked_by_me, count: post.likes_count ?? 0 });
  if (saved.liked !== !!post.liked_by_me || saved.count !== (post.likes_count ?? 0)) {
    setSaved({ liked: !!post.liked_by_me, count: post.likes_count ?? 0 });
    setLiked(!!post.liked_by_me);
    setCount(post.likes_count ?? 0);
  }

  const toggle = () => {
    const next = !liked;
    setLiked(next);
    setCount((n) => Math.max(0, n + (next ? 1 : -1)));
    if (next) {
      scale.setValue(0.6);
      Animated.spring(scale, { toValue: 1, friction: 3, tension: 160, useNativeDriver: true }).start();
    } else {
      Animated.sequence([
        Animated.timing(scale, { toValue: 0.85, duration: 80, easing: Easing.out(Easing.quad), useNativeDriver: true }),
        Animated.timing(scale, { toValue: 1, duration: 120, useNativeDriver: true }),
      ]).start();
    }
    likePost(post.id, next).catch(() => {
      setLiked(!next);
      setCount((n) => Math.max(0, n + (next ? -1 : 1)));
    });
  };

  return (
    <Pressable
      onPress={toggle}
      accessibilityRole="button"
      accessibilityState={{ selected: liked }}
      accessibilityLabel={liked ? tr('Unlike') : tr('Like')}
      hitSlop={4}
      className="h-10 flex-row items-center gap-2 rounded-xl px-3.5"
      style={({ pressed }) => ({ backgroundColor: liked ? c.dangerSoft : c.surface2, opacity: pressed ? 0.85 : 1 })}
    >
      <Animated.View style={{ transform: [{ scale }] }}>
        <Icon name="heart" size={20} color={liked ? c.heart : c.text} fill={liked} />
      </Animated.View>
      <Text weight="bold" className="text-[14px]" style={liked ? { color: c.heart } : undefined}>{String(count)}</Text>
    </Pressable>
  );
}