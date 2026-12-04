import { Tabs, usePathname } from 'expo-router';
import { useEffect } from 'react';
import { View } from 'react-native';

import { BottomNav, ChatFab } from '@/components/BottomNav';
import { NotificationPrompt } from '@/components/NotificationPrompt';
import { PopupHost } from '@/components/PopupHost';
import { checkNotifications } from '@/notifications/reminders';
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

  // Notifications: set up push (again each start: the address can change), or ask to turn them on.
  useEffect(() => {
    const timer = setTimeout(() => checkNotifications().catch(() => undefined), 1200);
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
      <NotificationPrompt />
    </View>
  );
}
