import { router, type Tabs } from 'expo-router';
import type { ComponentProps } from 'react';
import { Pressable, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

import { useT } from '@/i18n';
import { featuresStore } from '@/learner/local';
import { useTheme } from '@/theme/theme';

import { Icon } from './Icon';
import { Press } from './noor';
import { Text } from './ui';

/**
 * The web app's floating bottom navigation (.noor-bottom-nav): a white
 * rounded bar 16 px above the bottom, 12 px from the sides; the active tab is
 * a navy pill.
 */
type BottomTabBarProps = Parameters<NonNullable<ComponentProps<typeof Tabs>['tabBar']>>[0];

const TABS: Record<string, { label: string; icon: string }> = {
  index: { label: 'Home', icon: 'home' },
  journey: { label: 'Journey', icon: 'map' },
  daily: { label: 'Daily', icon: 'square-check' },
  community: { label: 'Community', icon: 'users' },
  profile: { label: 'Profile', icon: 'user' },
};

export function BottomNav({ state, navigateToTab }: BottomTabBarProps) {
  return (
    <NavBar
      items={state.routes.map((route, index) => ({ key: route.key, name: route.name, active: state.index === index, go: () => navigateToTab(route.key) }))}
    />
  );
}

/**
 * The same bar on screens outside the tabs (a journey's map, Courses, a quiz
 * review…): the learner is still "in" a tab — Journey by default — and can
 * jump to any other.
 */
export function StaticBottomNav({ active = 'journey' }: { active?: keyof typeof TABS }) {
  return (
    <NavBar
      items={Object.keys(TABS).map((name) => ({
        key: name,
        name,
        active: name === active,
        go: () => router.navigate((name === 'index' ? '/(tabs)' : `/(tabs)/${name}`) as never),
      }))}
      activeTappable
    />
  );
}

function NavBar({ items, activeTappable }: { items: { key: string; name: string; active: boolean; go: () => void }[]; activeTappable?: boolean }) {
  const t = useT();
  const { c, isDark } = useTheme();
  const insets = useSafeAreaInsets();

  return (
    <View
      pointerEvents="box-none"
      style={{ position: 'absolute', left: 12, right: 12, bottom: insets.bottom + 16, alignItems: 'center' }}
    >
      <View
        accessibilityRole="tablist"
        className="border border-np-border bg-np-surface"
        style={{
          width: '100%',
          maxWidth: 456,
          height: 74,
          padding: 8,
          borderRadius: 24,
          flexDirection: 'row',
          gap: 2,
          shadowColor: '#0B2526',
          shadowOpacity: isDark ? 0.55 : 0.16,
          shadowRadius: 16,
          shadowOffset: { width: 0, height: 12 },
          elevation: 12,
        }}
      >
        {items.map((item) => {
          const tab = TABS[item.name];
          if (!tab) return null;
          const active = item.active;
          return (
            <Pressable
              key={item.key}
              accessibilityRole="tab"
              accessibilityState={{ selected: active }}
              accessibilityLabel={t(tab.label)}
              onPress={() => {
                if (!active || activeTappable) item.go();
              }}
              style={{
                flex: 1,
                minWidth: 0,
                height: 58,
                borderRadius: 16,
                alignItems: 'center',
                justifyContent: 'center',
                gap: 3,
                backgroundColor: active ? c.primary : 'transparent',
              }}
            >
              <Icon name={tab.icon} size={22} color={active ? c.onPrimary : c.textMuted} />
              <Text weight={active ? 'bold' : 'regular'} numberOfLines={1} style={{ fontSize: 12 }} className={active ? 'text-np-on-primary' : 'text-np-text-muted'}>
                {t(tab.label)}
              </Text>
            </Pressable>
          );
        })}
      </View>
    </View>
  );
}

/**
 * "Ask Rihla" (.noor-chat-fab): round navy button with a gold sparkle dot,
 * above the nav bar — higher on screens that have their own bottom bar
 * (journey "continue", community "+"). Only while the chat is switched on in
 * the admin: otherwise Search is on the home screen, the journey header and
 * the profile, so no floating button.
 */
export function ChatFab({ raised }: { raised?: boolean }) {
  const t = useT();
  const { c, isDark } = useTheme();
  const insets = useSafeAreaInsets();
  const chat = !!featuresStore.use().chat;
  if (!chat) return null;
  return (
    <Press
      onPress={() => router.push('/chat')}
      accessibilityRole="button"
      accessibilityLabel={t('Ask Rihla')}
      style={{
        position: 'absolute',
        right: 16,
        bottom: insets.bottom + (raised ? 176 : 104),
        width: 58,
        height: 58,
        borderRadius: 29,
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
      <Icon name="message-circle" size={24} color={c.onPrimary} />
      {(
        <View style={{ position: 'absolute', top: 2, right: 2, width: 18, height: 18, borderRadius: 9, backgroundColor: c.accent, borderWidth: 2, borderColor: c.bg, alignItems: 'center', justifyContent: 'center' }}>
          <Icon name="sparkles" size={10} color="#061B1C" />
        </View>
      )}
    </Press>
  );
}
