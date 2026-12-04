import { useEffect, useRef, useState } from 'react';
import { AppState, Modal, View } from 'react-native';

import { useT } from '@/i18n';
import { enableNotifications, notificationPrompt, permissionGranted, turnedOn } from '@/notifications/reminders';
import { Themed, useTheme } from '@/theme/theme';

import { Icon } from './Icon';
import { Display, PrimaryButton, SecondaryButton } from './noor';
import { Text } from './ui';

/**
 * "Turn on notifications": shown while they are off (on opening the app,
 * every few days, and from Settings → Daily reminders). "Turn on" asks
 * Android; when Android won't ask any more it opens Rihla's notification
 * settings, and this window notices when the learner comes back.
 */
export function NotificationPrompt() {
  const t = useT();
  const { c } = useTheme();
  const visible = notificationPrompt.use();
  const [refused, setRefused] = useState(false);
  const waitingForSettings = useRef(false);

  // Back from the phone's settings: allowed now → set everything up and close.
  useEffect(() => {
    const sub = AppState.addEventListener('change', async (state) => {
      if (state !== 'active' || !waitingForSettings.current) return;
      waitingForSettings.current = false;
      if (await permissionGranted()) {
        await turnedOn(true).catch(() => undefined);
        notificationPrompt.set(false);
      } else {
        setRefused(true);
      }
    });
    return () => sub.remove();
  }, []);

  if (!visible) return null;

  const close = () => {
    setRefused(false);
    notificationPrompt.set(false);
  };

  const turnOn = async () => {
    const result = await enableNotifications().catch(() => 'refused' as const);
    if (result === 'granted') close();
    else if (result === 'settings') waitingForSettings.current = true;
    else setRefused(true);
  };

  return (
    <Modal visible transparent animationType="fade" onRequestClose={close}>
      <Themed style={{ flex: 1, backgroundColor: 'rgba(3,14,15,0.6)', alignItems: 'center', justifyContent: 'center', padding: 24 }}>
        <View accessibilityViewIsModal className="w-full gap-4 rounded-3xl border border-np-border bg-np-surface p-6" style={{ maxWidth: 420 }}>
          <View className="h-16 w-16 items-center justify-center self-center rounded-full" style={{ backgroundColor: c.primarySoft }}>
            <Icon name="bell" size={30} color={c.primary} />
          </View>
          <Display size={22} className="text-center">{t('Turn on notifications')}</Display>
          <Text className="text-center text-[15px] leading-[23px] text-np-text-muted">
            {t('Get your daily reminders, gifts and news from the Rihla team, and a heads-up before your streak ends.')}
          </Text>
          {refused ? (
            <Text className="text-center text-[13px] leading-[20px] text-np-text-muted">
              {t('Notifications are still off. Tap "Turn on", then allow notifications for Rihla.')}
            </Text>
          ) : null}
          <View className="gap-2.5 pt-1">
            <PrimaryButton title={t('Turn on')} icon="bell" onPress={turnOn} />
            <SecondaryButton title={t('Not now')} onPress={close} />
          </View>
        </View>
      </Themed>
    </Modal>
  );
}
