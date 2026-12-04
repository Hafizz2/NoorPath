import { Tabs, usePathname } from 'expo-router';
import { useEffect } from 'react';
import { View } from 'react-native';

import { BottomNav, ChatFab } from '@/components/BottomNav';
import { PopupHost } from '@/components/PopupHost';
import { askOnFirstOpen, registerForPush } from '@/notifications/reminders';
import { syncIfStale } from '@/sync/engine';
import { useTheme } from '@/theme/theme';

/**
 * The five main screens with the web app's floating bottom navigation and
 * the "Ask Rihla" chat button (raised above the journey's "continue" bar and
 * the community's "+" button, as on the web). Pop-ups from the team show on
 * top of them.
 */
export default function TabsLayout() {
  const { c } = useTheme();
  const pathname = usePathname();
  const raised = pathname.startsWith('/journey') || pathname.startsWith('/community');

  // The first time the app opens after signing in: may we send notifications?
  useEffect(() => {
    // …and register for the team's push notifications (again each start: the address can change).
    const timer = setTimeout(() => askOnFirstOpen().then(registerForPush).catch(() => undefined), 1200);
    return () => clearTimeout(timer);
  }, []);

  // Switching tabs brings fresh data when there is internet.
  useEffect(() => {
    syncIfStale();
  }, [pathname]);

  return (
    <View style={{ flex: 1, backgroundColor: c.bg }}>
      <Tabs
        tabBar={(props) => <BottomNav {...props} />}
        screenOptions={{ headerShown: false, sceneStyle: { backgroundColor: c.bg } }}
      >
        <Tabs.Screen name="index" />
        <Tabs.Screen name="journey" />
        <Tabs.Screen name="daily" />
        <Tabs.Screen name="community" />
        <Tabs.Screen name="profile" />
      </Tabs>
      <ChatFab raised={raised} />
      <PopupHost />
    </View>
  );
}
