import { Redirect, router } from 'expo-router';
import { useEffect, useRef, useState } from 'react';
import { Pressable, ScrollView, TextInput, View, type ScrollViewInstance } from 'react-native';
import { KeyboardAvoidingView } from 'react-native-keyboard-controller';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import Svg, { Path } from 'react-native-svg';

import { api } from '@/api/client';
import { Icon } from '@/components/Icon';
import { Display, HeroButton, NoorCard, PillLink, Tile } from '@/components/noor';
import { Text } from '@/components/ui';
import { getSearchIndex } from '@/content/repo';
import { search, type SearchResult } from '@/content/search';
import { localeStore, t, useT } from '@/i18n';
import { featuresStore } from '@/learner/local';
import { createStore } from '@/lib/store';
import { isOnline } from '@/net/network';
import { fonts } from '@/theme/tokens';
import { useTheme } from '@/theme/theme';

/**
 * "Ask Rihla" (web: partials/noor-chat): answers from the lessons, guides and
 * daily tasks on the phone, so it works offline. Kept while the app is open.
 */
type Message = { from: 'me' | 'bot'; text: string; results?: SearchResult[]; total?: number; query?: string; mentor?: boolean };

const greeting = (): Message => ({ from: 'bot', text: t('Assalamu alaikum! Ask me anything about Islam — I will look through our lessons and guides for you.') });
const chatStore = createStore<Message[]>([]);

const KINDS: Record<string, { icon: string; label: string }> = {
  lesson: { icon: 'book-open', label: 'Lesson' },
  guide: { icon: 'map', label: 'Guide' },
  task: { icon: 'square-check', label: 'Daily task' },
};

export default function Chat() {
  // Switched off in the admin (the default): plain search instead of a conversation.
  if (!featuresStore.use().chat) return <Redirect href="/search" />;
  return <ChatScreen />;
}

function ChatScreen() {
  const tr = useT();
  const { c } = useTheme();
  const insets = useSafeAreaInsets();
  const stored = chatStore.use();
  const messages = stored.length ? stored : [greeting()];
  const [input, setInput] = useState('');
  const [thinking, setThinking] = useState(false);
  const scroller = useRef<ScrollViewInstance>(null);

  useEffect(() => {
    const timer = setTimeout(() => scroller.current?.scrollToEnd({ animated: true }), 60);
    return () => clearTimeout(timer);
  }, [messages.length, thinking]);

  const send = async (text: string) => {
    const question = text.trim();
    if (!question || thinking) return;
    setInput('');
    const asked = [...messages, { from: 'me' as const, text: question }];
    chatStore.set(asked);
    setThinking(true);
    // A short pause so the answer doesn't flash in before the question is read.
    const [index] = await Promise.all([getSearchIndex(), new Promise((r) => setTimeout(r, 450))]);
    const results = search(index, question, 30);
    let reply: Message;
    if (results.length) {
      reply = { from: 'bot', text: t('Here is what I found in our lessons:'), results: results.slice(0, 4), total: results.length, query: question };
    } else {
      if (isOnline()) api('/search/misses', { method: 'POST', body: { q: question } }).catch(() => undefined);
      reply = { from: 'bot', text: t("I couldn't find that in our lessons yet. I've passed your question on so our teachers can add it. A mentor near you can also help."), mentor: true };
    }
    setThinking(false);
    chatStore.set([...asked, reply]);
  };

  const open = (url: string) => {
    const [, kind, key] = url.split('/');
    if (kind === 'lessons') router.push(`/lesson/${key}`);
    else if (kind === 'guides') router.push(`/guide/${key}`);
    else router.push('/(tabs)/daily');
  };

  return (
    <KeyboardAvoidingView className="flex-1 bg-np-bg" behavior="padding">
      <View className="flex-row items-center gap-2.5 bg-np-hero px-4 pb-4" style={{ paddingTop: insets.top + 14, borderBottomLeftRadius: 24, borderBottomRightRadius: 24 }}>
        <View className="h-10 w-10 items-center justify-center rounded-full bg-np-hero-accent">
          <Icon name="sparkles" size={20} color="#061B1C" />
        </View>
        <View className="min-w-0 flex-1">
          <Display size={20} className="text-np-on-hero">{tr('Ask Rihla')}</Display>
          <Text className="text-[13px] text-white/70">{tr('Answers from our lessons and guides')}</Text>
        </View>
        {messages.length > 1 ? <HeroButton icon="refresh" iconSize={18} label={tr('New chat')} onPress={() => chatStore.set([])} /> : null}
        <HeroButton icon="x" iconSize={20} label={tr('Close chat')} onPress={() => router.back()} />
      </View>

      <ScrollView ref={scroller} className="flex-1" contentContainerStyle={{ padding: 16, paddingTop: 18, gap: 14 }} keyboardShouldPersistTaps="handled">
        {messages.map((m, i) =>
          m.from === 'me' ? (
            <View key={i} className="flex-row justify-end">
              <View className="max-w-[85%] bg-np-primary px-3.5 py-2.5" style={{ borderRadius: 16, borderTopRightRadius: 4 }}>
                <Text className="text-[15px] leading-[22px] text-np-on-primary">{m.text}</Text>
              </View>
            </View>
          ) : (
            <View key={i} className="flex-row">
              <BotAvatar />
              <View className="min-w-0 flex-1 gap-2">
                <View className="max-w-[92%] self-start border border-np-border bg-np-surface px-3.5 py-2.5" style={{ borderRadius: 16, borderTopLeftRadius: 4 }}>
                  <Text className="text-[15px] leading-[22px]">{m.text}</Text>
                </View>
                {(m.results ?? []).map((r) => (
                  <NoorCard key={`${r.doc.k}${r.doc.id}`} radius={14} onPress={() => open(r.doc.url)} style={{ padding: 12, gap: 6 }}>
                    <View className="flex-row items-center gap-2.5">
                      <Tile icon={KINDS[r.doc.k]?.icon ?? 'book-open'} size={32} radius={9} />
                      <View className="min-w-0 flex-1">
                        <Text weight="extra" className="text-[15px] leading-[20px]">{r.doc.title}</Text>
                        <Text numberOfLines={1} className="text-[12.5px] text-np-text-muted">{r.doc.sub || tr(KINDS[r.doc.k]?.label ?? 'Lesson')}</Text>
                      </View>
                      <Icon name="chevron-right" size={16} color={c.textFaint} />
                    </View>
                    {r.snippet ? <Text numberOfLines={3} className="text-[13.5px] leading-[21px] text-np-text-muted">{r.snippet}</Text> : null}
                  </NoorCard>
                ))}
                {m.total && m.results && m.total > m.results.length ? (
                  <PillLink label={tr('See all :count results', { count: m.total })} onPress={() => router.push({ pathname: '/search', params: { q: m.query } })} />
                ) : null}
                {m.mentor && featuresStore.get().mentors ? <PillLink icon="users" label={tr('Find a mentor')} onPress={() => router.push('/mentors')} /> : null}
              </View>
            </View>
          ),
        )}

        {thinking ? (
          <View className="flex-row">
            <BotAvatar />
            <View className="flex-row gap-1.5 self-start border border-np-border bg-np-surface px-4 py-3.5" style={{ borderRadius: 16, borderTopLeftRadius: 4 }} accessibilityLabel={tr('Searching…')}>
              {[0, 1, 2].map((d) => (
                <View key={d} className="h-[7px] w-[7px] rounded-full bg-np-text-faint" />
              ))}
            </View>
          </View>
        ) : null}

        {messages.length <= 1 && !thinking ? (
          <View className="flex-row flex-wrap gap-2 pl-11">
            {[tr('How do I make wudu?'), tr('How do I pray?'), tr('What breaks the fast?'), tr('What is the shahada?')].map((starter) => (
              <Pressable key={starter} onPress={() => send(starter)} className="min-h-[36px] justify-center rounded-full bg-np-accent-soft px-3.5 py-1.5" accessibilityRole="button">
                <Text weight="bold" className="text-[14px] text-np-accent-text">{starter}</Text>
              </Pressable>
            ))}
          </View>
        ) : null}
      </ScrollView>

      <Text className="px-5 pb-2 pt-1 text-center text-[12.5px] leading-[18px] text-np-text-faint">
        {tr('Answers come from Rihla lessons. For your own situation, please ask an imam or a mentor.')}
      </Text>
      <View className="flex-row items-center gap-2 border-t border-np-border bg-np-surface px-3 pt-2.5" style={{ paddingBottom: insets.bottom + 10 }}>
        <TextInput
          value={input}
          onChangeText={setInput}
          onSubmitEditing={() => send(input)}
          returnKeyType="send"
          maxLength={200}
          placeholder={tr('Ask a question…')}
          placeholderTextColor={c.textFaint}
          className="h-12 min-w-0 flex-1 rounded-full border border-np-border-strong bg-np-bg px-4 text-[16px] text-np-text"
          style={{ fontFamily: localeStore.get() === 'am' ? fonts.ethiopic : fonts.body }}
          accessibilityLabel={tr('Ask a question…')}
        />
        <Pressable
          onPress={() => send(input)}
          disabled={!input.trim() || thinking}
          accessibilityRole="button"
          accessibilityLabel={tr('Send')}
          className="h-12 w-12 items-center justify-center rounded-full bg-np-primary"
          style={{ opacity: !input.trim() || thinking ? 0.45 : 1 }}
        >
          <Icon name="send" size={20} color={c.onPrimary} />
        </Pressable>
      </View>
    </KeyboardAvoidingView>
  );
}

/** The little gold moon avatar beside Rihla's messages (web: .noor-chat-row::before). */
function BotAvatar() {
  const { c } = useTheme();
  return (
    <View className="mr-2.5 h-8 w-8 items-center justify-center rounded-full bg-np-accent-soft">
      <Svg width={18} height={18} viewBox="0 0 48 48">
        <Path d="M27.6 3.2a5.4 5.4 0 1 0 0 9.6 4.4 4.4 0 1 1 0-9.6z" fill={c.accent} />
        <Path d="M11 45V26a13 13 0 0 1 26 0v19" fill="none" stroke={c.accent} strokeWidth={4} strokeLinecap="round" />
      </Svg>
    </View>
  );
}
