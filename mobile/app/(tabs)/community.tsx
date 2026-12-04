import { router, useFocusEffect } from 'expo-router';
import { useCallback, useEffect, useMemo, useState } from 'react';
import { Alert, Modal, Pressable, RefreshControl, ScrollView, TextInput, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

import { cachedPosts, myWaitingPosts, refreshPosts } from '@/community/posts';
import { Icon } from '@/components/Icon';
import { Display, Eyebrow, HeroButton, HeroPanel, NAV_SPACE, NoorCard, Press, PrimaryButton } from '@/components/noor';
import { PostCard } from '@/components/PostCard';
import { OfflineNote, Text } from '@/components/ui';
import type { Post } from '@/content/types';
import { localeStore, useT } from '@/i18n';
import { useKeyboardHeight } from '@/lib/keyboard';
import { createPost } from '@/learner/actions';
import { userStore } from '@/learner/local';
import { useData } from '@/lib/useData';
import { isOnline, useNetwork } from '@/net/network';
import { fonts } from '@/theme/tokens';
import { Themed, useTheme } from '@/theme/theme';

type Filter = 'for-you' | 'mine' | 'Milestone' | 'Question';
const TAGS = ['My story', 'Milestone', 'Question'] as const;

/** Community — the web's pages/community-index. The newest stories are kept for offline reading. */
export default function Community() {
  const t = useT();
  const { c, isDark } = useTheme();
  const insets = useSafeAreaInsets();
  const { online } = useNetwork();
  const me = userStore.use();
  const posts = useData(cachedPosts);
  const waiting = useData(myWaitingPosts);
  const [refreshing, setRefreshing] = useState(false);
  const [searchOpen, setSearchOpen] = useState(false);
  const [query, setQuery] = useState('');
  const [filter, setFilter] = useState<Filter>('for-you');
  const [composing, setComposing] = useState(false);

  useEffect(() => {
    if (online) refreshPosts().catch(() => undefined);
  }, [online]);
  // Each time the tab is opened with internet: the newest stories and likes.
  useFocusEffect(
    useCallback(() => {
      if (isOnline()) refreshPosts().catch(() => undefined);
    }, []),
  );

  const shown = useMemo(() => {
    const q = query.trim().toLocaleLowerCase();
    return (posts ?? [])
      .filter((p: Post) => (filter === 'for-you' ? true : filter === 'mine' ? p.user?.id === me?.id : p.tag === filter))
      .filter((p) => !q || `${p.title ?? ''} ${p.body} ${p.user?.name ?? ''}`.toLocaleLowerCase().includes(q));
  }, [posts, filter, query, me?.id]);

  const filters: { id: Filter; label: string }[] = [
    { id: 'for-you', label: t('For you') },
    { id: 'mine', label: t('My story') },
    { id: 'Milestone', label: t('Milestones') },
    { id: 'Question', label: t('Questions') },
  ];

  return (
    <View className="flex-1 bg-np-bg">
      <ScrollView
        contentContainerStyle={{ paddingBottom: NAV_SPACE + 60 }}
        keyboardShouldPersistTaps="handled"
        refreshControl={
          <RefreshControl
            refreshing={refreshing}
            onRefresh={async () => {
              setRefreshing(true);
              await refreshPosts().catch(() => undefined);
              setRefreshing(false);
            }}
            colors={[c.primary]}
          />
        }
      >
        <HeroPanel variant="flat">
          <View className="flex-row items-start gap-3">
            <View className="min-w-0 flex-1 gap-1">
              <Eyebrow onHero>{t('Stories from new Muslims')}</Eyebrow>
              <Display size={32} className="text-np-on-hero">{t('Community')}</Display>
            </View>
            <HeroButton
              icon="search"
              iconSize={20}
              label={t('Search posts')}
              onPress={() => {
                setSearchOpen(!searchOpen);
                if (searchOpen) setQuery('');
              }}
            />
          </View>
        </HeroPanel>

        <View className="gap-[18px] px-5 pt-[18px]">
          {searchOpen ? (
            <View className="h-[52px] flex-row items-center gap-2.5 rounded-2xl border border-np-border-strong bg-np-surface px-3.5">
              <Icon name="search" size={18} color={c.textMuted} />
              <TextInput
                value={query}
                onChangeText={setQuery}
                autoFocus
                placeholder={t('Search stories…')}
                placeholderTextColor={c.textFaint}
                className="h-full min-w-0 flex-1 text-[16px] text-np-text"
                style={{ fontFamily: localeStore.get() === 'am' ? fonts.ethiopic : fonts.body }}
                accessibilityLabel={t('Search posts')}
              />
              {query ? (
                <Pressable onPress={() => setQuery('')} accessibilityLabel={t('Clear search')} className="h-9 w-9 items-center justify-center">
                  <Icon name="x" size={16} color={c.textMuted} />
                </Pressable>
              ) : null}
            </View>
          ) : null}

          <ScrollView horizontal showsHorizontalScrollIndicator={false} style={{ marginRight: -20 }} contentContainerStyle={{ gap: 8, paddingRight: 20 }}>
            {filters.map((f) =>
              filter === f.id ? (
                <View key={f.id} className="h-9 justify-center rounded-full bg-np-primary px-4">
                  <Text weight="bold" className="text-[14px] text-np-on-primary">{f.label}</Text>
                </View>
              ) : (
                <NoorCard key={f.id} radius={999} onPress={() => setFilter(f.id)} style={{ height: 36, paddingHorizontal: 16, justifyContent: 'center' }}>
                  <Text weight="bold" className="text-[14px]">{f.label}</Text>
                </NoorCard>
              ),
            )}
          </ScrollView>

          <OfflineNote text={t('You are offline. These are the stories saved on your phone.')} />

          {(waiting ?? []).map((post, i) => (
            <NoorCard key={`w${i}`} style={{ padding: 16, gap: 8, borderStyle: 'dashed' }}>
              <View className="flex-row items-center gap-1.5">
                <Icon name={post.state === 'rejected' ? 'x' : 'clock'} size={14} color={c.textMuted} />
                <Text weight="bold" className="text-[12px] text-np-text-muted">{post.state === 'rejected' ? t('Not published') : t('Waiting for review')}</Text>
              </View>
              <Text numberOfLines={3} className="text-[15px] leading-[22px] text-np-text-muted">{post.body}</Text>
            </NoorCard>
          ))}

          {posts && shown.length === 0 ? (
            <Text className="py-6 text-center text-[14px] text-np-text-muted">{query.trim() ? t('No stories match your search.') : t('No stories here yet. Be the first to share!')}</Text>
          ) : null}
          {shown.map((post) => (
            <PostCard key={post.id} post={post} onPress={() => router.push(`/post/${post.id}`)} />
          ))}
        </View>
      </ScrollView>

      {/* New post (.noor-fab) */}
      <Press
        onPress={() => setComposing(true)}
        accessibilityRole="button"
        accessibilityLabel={t('New post')}
        style={{
          position: 'absolute',
          right: 20,
          bottom: insets.bottom + 104,
          width: 56,
          height: 56,
          borderRadius: 18,
          backgroundColor: c.primary,
          alignItems: 'center',
          justifyContent: 'center',
          shadowColor: '#0B2526',
          shadowOpacity: isDark ? 0.55 : 0.16,
          shadowRadius: 16,
          shadowOffset: { width: 0, height: 12 },
          elevation: 10,
        }}
        pressedStyle={{ transform: [{ scale: 0.95 }] }}
      >
        <Icon name="plus" size={30} color={c.onPrimary} />
      </Press>

      <ComposeSheet visible={composing} onClose={() => setComposing(false)} />
    </View>
  );
}

/** "Share your story" bottom sheet (web: the composing panel). Works offline: sent later, then reviewed. */
function ComposeSheet({ visible, onClose }: { visible: boolean; onClose: () => void }) {
  const t = useT();
  // The sheet rises above the keyboard, so the story being typed stays in view.
  const keyboardHeight = useKeyboardHeight();
  const { c } = useTheme();
  const insets = useSafeAreaInsets();
  const [draft, setDraft] = useState('');
  const [tag, setTag] = useState<(typeof TAGS)[number]>('My story');

  const post = async () => {
    await createPost({ body: draft, tag });
    setDraft('');
    onClose();
    Alert.alert(t('Thank you for sharing'), t('Your story has been submitted and is awaiting review.'));
  };

  return (
    <Modal visible={visible} transparent animationType="slide" onRequestClose={onClose}>
      <Themed style={{ flex: 1, paddingBottom: keyboardHeight }}>
        <Pressable className="flex-1" style={{ backgroundColor: 'rgba(6,27,28,0.45)' }} onPress={onClose} accessibilityLabel={t('Close')} />
        <View className="gap-3.5 border-t border-np-border bg-np-surface px-5 pt-5" style={{ paddingBottom: insets.bottom + 28, borderTopLeftRadius: 16, borderTopRightRadius: 32 }}>
          <View className="h-[5px] w-11 self-center rounded-full bg-np-surface-2" />
          <View className="flex-row items-center justify-between">
            <Display size={20}>{t('Share your story')}</Display>
            <Pressable onPress={onClose} accessibilityLabel={t('Close')} className="h-10 w-10 items-center justify-center rounded-xl bg-np-surface-2">
              <Icon name="x" size={18} color={c.text} />
            </Pressable>
          </View>
          <Text weight="bold" className="text-[13px] text-np-text-muted">{t('What happened on your journey today?')}</Text>
          <TextInput
            value={draft}
            onChangeText={setDraft}
            multiline
            maxLength={5000}
            placeholder={t("My first Jumu'ah, a question about salah, a small win…")}
            placeholderTextColor={c.textFaint}
            className="h-[130px] rounded-2xl border border-np-border bg-np-surface-2 p-3.5 text-[15px] text-np-text"
            style={{ textAlignVertical: 'top', fontFamily: localeStore.get() === 'am' ? fonts.ethiopic : fonts.body }}
            accessibilityLabel={t('What happened on your journey today?')}
          />
          <View className="flex-row gap-2">
            {TAGS.map((value) =>
              tag === value ? (
                <View key={value} className="h-[34px] justify-center rounded-full bg-np-primary px-3.5">
                  <Text weight="bold" className="text-[13px] text-np-on-primary">{t(value)}</Text>
                </View>
              ) : (
                <NoorCard key={value} radius={999} onPress={() => setTag(value)} style={{ height: 34, paddingHorizontal: 14, justifyContent: 'center' }}>
                  <Text weight="bold" className="text-[13px]">{t(value)}</Text>
                </NoorCard>
              ),
            )}
          </View>
          <Text className="text-[12.5px] leading-[18px] text-np-text-muted">{t('Stories are read by a moderator before others see them. Please be kind and respectful.')}</Text>
          <PrimaryButton title={t('Post to community')} height={56} onPress={post} disabled={draft.trim().length < 3} style={{ borderRadius: 16 }} />
        </View>
      </Themed>
    </Modal>
  );
}
