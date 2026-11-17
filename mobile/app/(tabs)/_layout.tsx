import { Tabs } from 'expo-router';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

import { Icon } from '@/components/Icon';
import { localeStore, useT } from '@/i18n';
import { fonts } from '@/theme/tokens';
import { useTheme } from '@/theme/theme';

/** The bottom navigation, as on the web: Home, Journey, Daily, Community, Profile. */
export default function TabsLayout() {
  const t = useT();
  const { c } = useTheme();
  const insets = useSafeAreaInsets();
  const locale = localeStore.use();

  const tab = (title: string, icon: string) => ({
    title,
    tabBarIcon: ({ color }: { color: unknown }) => <Icon name={icon} size={22} color={String(color)} />,
  });

  return (
    <Tabs
      screenOptions={{
        headerShown: false,
        tabBarActiveTintColor: c.primary,
        tabBarInactiveTintColor: c.textFaint,
        tabBarStyle: { backgroundColor: c.surface, borderTopColor: c.border, height: 62 + insets.bottom, paddingTop: 6 },
        tabBarLabelStyle: { fontFamily: locale === 'am' ? fonts.ethiopicBold : fonts.bodyBold, fontSize: 11 },
      }}
    >
      <Tabs.Screen name="index" options={tab(t('Home'), 'home')} />
      <Tabs.Screen name="journey" options={tab(t('Journey'), 'map')} />
      <Tabs.Screen name="daily" options={tab(t('Daily'), 'square-check')} />
      <Tabs.Screen name="community" options={tab(t('Community'), 'users')} />
      <Tabs.Screen name="profile" options={tab(t('Profile'), 'user')} />
    </Tabs>
  );
}
