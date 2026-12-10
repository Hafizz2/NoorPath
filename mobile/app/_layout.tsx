import '../global.css';

import { Amiri_400Regular } from '@expo-google-fonts/amiri';
import { Manrope_400Regular, Manrope_700Bold, Manrope_800ExtraBold } from '@expo-google-fonts/manrope';
import { Newsreader_600SemiBold } from '@expo-google-fonts/newsreader';
import { NotoSansEthiopic_400Regular, NotoSansEthiopic_700Bold } from '@expo-google-fonts/noto-sans-ethiopic';
import { NotoSerifEthiopic_600SemiBold } from '@expo-google-fonts/noto-serif-ethiopic';
import { useFonts } from 'expo-font';
import * as Notifications from 'expo-notifications';
import { router, Stack } from 'expo-router';
import * as SplashScreen from 'expo-splash-screen';
import { StatusBar } from 'expo-status-bar';
import { useEffect, useState } from 'react';
import { GestureHandlerRootView } from 'react-native-gesture-handler';
import { KeyboardProvider } from 'react-native-keyboard-controller';
import { LogBox, View } from 'react-native';
import { SafeAreaInsetsContext, SafeAreaProvider, useSafeAreaInsets } from 'react-native-safe-area-context';

import { loadSession, sessionStore } from '@/auth/session';
import { loadMediaIndex } from '@/content/media';
import { startContentUpdates } from '@/content/updates';
import { isSetupDone } from '@/content/installer';
import { db, kvGet } from '@/db/database';
import { isLocale, localeStore } from '@/i18n';
import { reschedule } from '@/notifications/reminders';
import { APP_MAX_WIDTH } from '@/lib/layout';
import { startSync, syncNow } from '@/sync/engine';
import { loadTheme, ThemeProvider, useTheme } from '@/theme/theme';

SplashScreen.preventAutoHideAsync().catch(() => undefined);

// NativeWind (react-native-css-interop) registers React Native's ImageBackground when it
// starts, which prints this deprecation warning in development. Rihla never uses
// ImageBackground; remove this line once NativeWind stops touching it.
LogBox.ignoreLogs(['ImageBackground is deprecated']);

/** Opens the screen a reminder points to when the learner taps it. */
function useNotificationTaps() {
  useEffect(() => {
    const sub = Notifications.addNotificationResponseReceivedListener((response) => {
      const url = response.notification.request.content.data?.url;
      if (typeof url === 'string') router.push(url as never);
      syncNow();
    });
    // A gift or message pushed while the app is open: bring it into the inbox now.
    const received = Notifications.addNotificationReceivedListener((n) => {
      if (n.request.trigger && (n.request.trigger as { type?: string }).type === 'push') syncNow();
    });
    return () => {
      sub.remove();
      received.remove();
    };
  }, []);
}

export default function RootLayout() {
  const [fontsLoaded] = useFonts({
    Manrope_400Regular,
    Manrope_700Bold,
    Manrope_800ExtraBold,
    NotoSansEthiopic_400Regular,
    NotoSansEthiopic_700Bold,
    Newsreader_600SemiBold,
    NotoSerifEthiopic_600SemiBold,
    Amiri_400Regular,
  });
  const [ready, setReady] = useState(false);
  const session = sessionStore.use();

  useEffect(() => {
    (async () => {
      try {
        await db();
        const locale = await kvGet<string | null>('locale', null);
        if (isLocale(locale)) localeStore.set(locale);
        await loadTheme();
        await loadMediaIndex();
        await loadSession();
      } finally {
        setReady(true);
      }
    })();
  }, []);

  // Signed in and set up: start syncing, keep lessons updated, keep reminders scheduled.
  useEffect(() => {
    if (!ready || session !== 'signedIn') return;
    isSetupDone().then((done) => {
      if (!done) return;
      startSync();
      startContentUpdates();
      reschedule().catch(() => undefined);
    });
  }, [ready, session]);

  useNotificationTaps();

  useEffect(() => {
    if (ready && fontsLoaded) SplashScreen.hideAsync().catch(() => undefined);
  }, [ready, fontsLoaded]);

  if (!ready || !fontsLoaded) return null;

  return (
    <GestureHandlerRootView style={{ flex: 1 }}>
      {/* The app draws under the status and navigation bars itself (edge to edge, see Themed):
          without these the keyboard library pads the whole app by their height. */}
      <KeyboardProvider statusBarTranslucent navigationBarTranslucent preserveEdgeToEdge>
      <SafeAreaProvider>
        <ThemeProvider>
          <Themed />
        </ThemeProvider>
      </SafeAreaProvider>
      </KeyboardProvider>
    </GestureHandlerRootView>
  );
}

/**
 * Screens start below the phone's status bar (clock, battery): it gets its own
 * teal strip with light icons, and the screens see a top inset of 0, so
 * nothing is ever drawn underneath it.
 */
function Themed() {
  const { c } = useTheme();
  const insets = useSafeAreaInsets();
  return (
    <View style={{ flex: 1, backgroundColor: c.hero }}>
      <StatusBar style="light" />
      <View style={{ height: insets.top, backgroundColor: c.hero }} />
      <SafeAreaInsetsContext.Provider value={{ ...insets, top: 0 }}>
      {/* Tablets, foldables, landscape: the app stays a readable width, centred. */}
      <View style={{ flex: 1, backgroundColor: c.bg, alignItems: 'center' }}>
      <View style={{ flex: 1, width: '100%', maxWidth: APP_MAX_WIDTH }}>
      <Stack screenOptions={{ headerShown: false, contentStyle: { backgroundColor: c.bg }, animation: 'slide_from_right' }}>
        <Stack.Screen name="index" options={{ animation: 'none' }} />
        <Stack.Screen name="(tabs)" options={{ animation: 'none' }} />
        <Stack.Screen name="setup" options={{ gestureEnabled: false, animation: 'fade' }} />
        <Stack.Screen name="chat" options={{ animation: 'slide_from_bottom', presentation: 'fullScreenModal' }} />
      </Stack>
      </View>
      </View>
      </SafeAreaInsetsContext.Provider>
    </View>
  );
}
