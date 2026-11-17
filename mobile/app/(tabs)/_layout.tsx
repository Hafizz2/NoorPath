import { Tabs, usePathname } from 'expo-router';
import { View } from 'react-native';

import { BottomNav, ChatFab } from '@/components/BottomNav';
import { useTheme } from '@/theme/theme';

/**
 * The five main screens with the web app's floating bottom navigation and
 * the "Ask Rihla" chat button (raised above the journey's "continue" bar and
 * the community's "+" button, as on the web).
 */
export default function TabsLayout() {
  const { c } = useTheme();
  const pathname = usePathname();
  const raised = pathname.startsWith('/journey') || pathname.startsWith('/community');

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
    </View>
  );
}
