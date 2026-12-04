import * as WebBrowser from 'expo-web-browser';
import { router } from 'expo-router';
import { useEffect, useState } from 'react';
import { Animated, Easing, Image, Modal, ScrollView, View } from 'react-native';
import { Logo } from './Logo';

import { SITE_URL } from '@/config';
import { useT } from '@/i18n';
import { acknowledgePopup } from '@/learner/actions';
import { popupsStore } from '@/learner/local';
import { useTheme, Themed } from '@/theme/theme';

import { Display, PrimaryButton } from './noor';
import { Text } from './ui';

/**
 * Pop-up messages from the team (admin → Notifications → Pop-ups): the
 * first one not yet answered shows over the app; "OK" records it (offline
 * too — it is sent with the next sync) and the next one, if any, follows.
 */
export function PopupHost() {
  const t = useT();
  const { c } = useTheme();
  const popups = popupsStore.use();
  const popup = popups[0] ?? null;
  const [scale] = useState(() => new Animated.Value(0.9));

  useEffect(() => {
    if (!popup) return;
    scale.setValue(0.9);
    Animated.timing(scale, { toValue: 1, duration: 220, easing: Easing.out(Easing.back(1.6)), useNativeDriver: true }).start();
  }, [popup?.id, scale]); // eslint-disable-line react-hooks/exhaustive-deps

  if (!popup) return null;

  const ok = async () => {
    const link = popup.link_url;
    await acknowledgePopup(popup.id);
    if (!link || !/^(\/|https?:\/\/)/.test(link)) return; // only real links
    if (/^https?:\/\//.test(link) && !link.startsWith(SITE_URL)) WebBrowser.openBrowserAsync(link);
    else router.push(link.replace(SITE_URL, '').replace(/^\/app/, '') as never);
  };

  return (
    <Modal visible transparent animationType="fade" onRequestClose={() => undefined}>
      <Themed style={{ flex: 1, backgroundColor: 'rgba(3,14,15,0.6)', alignItems: 'center', justifyContent: 'center', padding: 24 }}>
        <Animated.View
          accessibilityViewIsModal
          className="w-full overflow-hidden rounded-3xl border border-np-border bg-np-surface"
          style={{ maxWidth: 420, maxHeight: '85%', transform: [{ scale }] }}
        >
          {popup.image_url ? (
            <Image source={{ uri: popup.image_url }} style={{ width: '100%', aspectRatio: 16 / 9, backgroundColor: c.surface2 }} resizeMode="cover" accessibilityIgnoresInvertColors />
          ) : (
            <View className="items-center bg-np-hero pb-5 pt-6">
              <Logo height={52} onHero />
            </View>
          )}
          <ScrollView contentContainerStyle={{ padding: 22, gap: 10 }}>
            <Display size={22} className="text-center">{popup.title}</Display>
            <Text className="text-center text-[15px] leading-[23px] text-np-text-muted">{popup.body}</Text>
          </ScrollView>
          <View className="px-5 pb-5">
            <PrimaryButton title={popup.button_label || t('OK')} onPress={ok} />
          </View>
          {popups.length > 1 ? (
            <View className="items-center pb-4">
              <Text className="text-[12px] text-np-text-faint">{t(':current of :total', { current: 1, total: popups.length })}</Text>
            </View>
          ) : null}
        </Animated.View>
      </Themed>
    </Modal>
  );
}
