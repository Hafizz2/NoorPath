import * as WebBrowser from 'expo-web-browser';
import { router } from 'expo-router';
import { useEffect, useRef, useState } from 'react';
import { Alert, Pressable, Switch, View } from 'react-native';

import { api, OfflineError } from '@/api/client';
import { forgetAccount, signOut } from '@/auth/session';
import { LanguageSwitch } from '@/components/LanguageSwitch';
import { Button, Card, fileSize, Hero, ProgressBar, Row, Screen, SectionTitle, Segmented, Text } from '@/components/ui';
import { APP_VERSION, DISTRIBUTION, LINKS } from '@/config';
import { removeDownloadedRecordings } from '@/content/media';
import { downloadAllAudio, firstUnitRefs, getDownloadSettings, recordingSizes, setDownloadSettings, StorageFullError } from '@/content/installer';
import { t, useT } from '@/i18n';
import { useData } from '@/lib/useData';
import { useNetwork } from '@/net/network';
import { DEFAULT_REMINDERS, getReminderSettings, REMINDER_HOURS, saveReminders, type ReminderSettings } from '@/notifications/reminders';
import { pendingCount } from '@/sync/queue';
import { syncNow } from '@/sync/engine';
import { setTheme, themeChoice, type ThemeChoice } from '@/theme/theme';

export default function Settings() {
  const tr = useT();
  const theme = themeChoice.use();
  const pending = pendingCount.use();

  return (
    <Screen padded={false}>
      <Hero back title={t('Settings')} />
      <View className="gap-4 px-5">
        <SectionTitle>{t('Language')}</SectionTitle>
        <LanguageSwitch />

        <SectionTitle>{t('Appearance')}</SectionTitle>
        <Segmented<ThemeChoice>
          value={theme}
          onChange={setTheme}
          options={[
            { value: 'system', label: t('Automatic') },
            { value: 'light', label: t('Light') },
            { value: 'dark', label: t('Dark') },
          ]}
        />

        <Downloads />
        <Reminders />

        <SectionTitle>{t('Account')}</SectionTitle>
        <Card className="gap-0 py-1">
          <Row icon="refresh" title={t('Sync now')} subtitle={pending ? t(':count changes waiting to sync', { count: pending }) : t('Everything is saved')} onPress={() => syncNow()} />
          <Row icon="lock" title={t('Privacy Policy')} onPress={() => WebBrowser.openBrowserAsync(LINKS.privacy)} />
          <Row icon="file-text" title={t('Terms of use')} onPress={() => WebBrowser.openBrowserAsync(LINKS.terms)} />
          <Row icon="log-out" title={t('Log out')} onPress={() => confirmSignOut(pending)} />
        </Card>
        <DeleteAccount />

        <View className="items-center gap-1 py-4">
          <Text className="text-xs text-np-text-faint">{`Rihla ${APP_VERSION}${DISTRIBUTION === 'direct' ? ' · APK' : ''}`}</Text>
          {DISTRIBUTION === 'direct' ? (
            <Pressable onPress={() => WebBrowser.openBrowserAsync(LINKS.download)} accessibilityRole="link">
              <Text weight="bold" className="text-xs text-np-primary-text">{t('Check for a newer version')}</Text>
            </Pressable>
          ) : null}
        </View>
      </View>
    </Screen>
  );
}

function confirmSignOut(pending: number) {
  const go = async () => {
    await signOut();
    router.replace('/welcome');
  };
  Alert.alert(
    t('Log out?'),
    pending ? t('You have :count changes that are not sent yet. If you log out now, they will be lost. Connect to the internet first to keep them.', { count: pending }) : undefined,
    [
      { text: t('Cancel'), style: 'cancel' },
      { text: t('Log out'), style: 'destructive', onPress: go },
    ],
  );
}

/** "Download all audio": size shown, Wi-Fi only by default, can be removed again. */
function Downloads() {
  const t = useT();
  const { online, wifi } = useNetwork();
  const sizes = useData(() => recordingSizes('audio'));
  const settings = useData(getDownloadSettings);
  const [progress, setProgress] = useState<{ done: number; total: number } | null>(null);
  const [message, setMessage] = useState<string | null>(null);
  const stop = useRef(false);
  useEffect(() => () => void (stop.current = true), []);

  if (!sizes || !settings) return null;
  const remaining = sizes.total - sizes.downloaded;
  const blockedByWifi = settings.wifiOnly && !wifi;

  const start = async () => {
    setMessage(null);
    await setDownloadSettings({ ...settings, downloadAllAudio: true });
    stop.current = false;
    setProgress({ done: 0, total: remaining });
    try {
      await downloadAllAudio((done, total) => setProgress({ done, total }), () => stop.current || (settings.wifiOnly && !wifi));
    } catch (error) {
      setMessage(error instanceof StorageFullError ? t('Your phone needs :size more free space. Free some space and try again.', { size: fileSize(error.neededBytes) }) : error instanceof OfflineError ? t('You are offline. Connect to the internet and try again.') : null);
    }
    setProgress(null);
  };

  const remove = () =>
    Alert.alert(t('Remove downloaded audio?'), t('You can download it again later. The first unit stays on your phone.'), [
      { text: t('Cancel'), style: 'cancel' },
      {
        text: t('Remove'),
        style: 'destructive',
        onPress: async () => {
          await setDownloadSettings({ ...settings, downloadAllAudio: false });
          await removeDownloadedRecordings(await firstUnitRefs());
        },
      },
    ]);

  return (
    <>
      <SectionTitle>{t('Downloads')}</SectionTitle>
      <Card className="gap-3">
        <Text weight="bold">{t('Lesson audio')}</Text>
        <Text className="text-[13px] text-np-text-muted">
          {sizes.count ? t(':downloaded of :total on this phone', { downloaded: fileSize(sizes.downloaded), total: fileSize(sizes.total) }) : t('There is no audio to download yet.')}
        </Text>
        {sizes.total > 0 ? <ProgressBar value={sizes.downloaded / sizes.total} /> : null}
        {progress ? (
          <>
            <ProgressBar value={progress.total ? progress.done / progress.total : 0} tall />
            <Button title={t('Pause')} variant="secondary" onPress={() => (stop.current = true)} />
          </>
        ) : remaining > 0 ? (
          <Button
            title={t('Download all audio (:size)', { size: fileSize(remaining) })}
            icon="download"
            disabled={!online || blockedByWifi}
            onPress={start}
          />
        ) : null}
        {blockedByWifi && remaining > 0 && !progress ? <Text className="text-[13px] text-np-text-muted">{t('Connect to Wi-Fi to download, or turn off "Wi-Fi only".')}</Text> : null}
        {message ? <Text className="text-[13px] text-np-danger">{message}</Text> : null}
        <View className="flex-row items-center justify-between">
          <Text className="flex-1 text-[15px]">{t('Download on Wi-Fi only')}</Text>
          <Switch value={settings.wifiOnly} onValueChange={(wifiOnly) => setDownloadSettings({ ...settings, wifiOnly }).then(() => setMessage(null))} accessibilityLabel={t('Download on Wi-Fi only')} />
        </View>
        {sizes.downloaded > 0 ? <Button title={t('Remove downloaded audio')} variant="ghost" onPress={remove} /> : null}
      </Card>
    </>
  );
}

/** Daily reminders, scheduled on the phone. */
function Reminders() {
  const t = useT();
  const [settings, setSettings] = useState<ReminderSettings>(DEFAULT_REMINDERS);
  useEffect(() => {
    getReminderSettings().then(setSettings);
  }, []);

  const update = async (next: ReminderSettings) => {
    setSettings(next);
    const ok = await saveReminders(next);
    if (!ok) {
      setSettings({ ...next, enabled: false });
      Alert.alert(t('Notifications are turned off'), t('Allow notifications for Rihla in your phone settings to get reminders.'));
    }
  };

  const hourPicker = (label: string, value: number, key: 'tasksHour' | 'lessonHour') => (
    <View className="gap-2">
      <Text className="text-[13px] text-np-text-muted">{label}</Text>
      <View className="flex-row flex-wrap gap-1.5">
        {REMINDER_HOURS.map((hour) => (
          <Pressable
            key={hour}
            onPress={() => update({ ...settings, [key]: hour })}
            accessibilityRole="radio"
            accessibilityState={{ selected: value === hour }}
            className={`h-9 min-w-[52px] items-center justify-center rounded-xl px-2 ${value === hour ? 'bg-np-primary' : 'bg-np-surface-2'}`}
          >
            <Text weight="bold" className={`text-[13px] ${value === hour ? 'text-np-on-primary' : 'text-np-text-muted'}`}>{`${String(hour).padStart(2, '0')}:00`}</Text>
          </Pressable>
        ))}
      </View>
    </View>
  );

  return (
    <>
      <SectionTitle>{t('Reminders')}</SectionTitle>
      <Card className="gap-4">
        <View className="flex-row items-center justify-between">
          <View className="flex-1 gap-0.5 pr-3">
            <Text weight="bold">{t('Daily reminders')}</Text>
            <Text className="text-[13px] text-np-text-muted">{t('A gentle reminder for your daily tasks and your next lesson. Works without internet.')}</Text>
          </View>
          <Switch value={settings.enabled} onValueChange={(enabled) => update({ ...settings, enabled })} accessibilityLabel={t('Daily reminders')} />
        </View>
        {settings.enabled ? (
          <>
            {hourPicker(t('Daily tasks reminder'), settings.tasksHour, 'tasksHour')}
            {hourPicker(t('Lesson reminder'), settings.lessonHour, 'lessonHour')}
          </>
        ) : null}
      </Card>
    </>
  );
}

/** Deleting the account from inside the app (required by Google Play). */
function DeleteAccount() {
  const t = useT();
  const { online } = useNetwork();
  const [busy, setBusy] = useState(false);

  const remove = () =>
    Alert.alert(
      t('Delete your account?'),
      t('This deletes your account, progress, points, badges, daily tasks and community posts for good. It cannot be undone.'),
      [
        { text: t('Cancel'), style: 'cancel' },
        {
          text: t('Delete my account permanently'),
          style: 'destructive',
          onPress: async () => {
            setBusy(true);
            try {
              await api('/me', { method: 'DELETE' });
              await forgetAccount();
              Alert.alert(t('Your account has been deleted'));
              router.replace('/welcome');
            } catch (error) {
              Alert.alert(error instanceof OfflineError ? t('You are offline. Connect to the internet and try again.') : t('Something went wrong. Please try again.'));
            } finally {
              setBusy(false);
            }
          },
        },
      ],
    );

  return (
    <View className="gap-2">
      <Button title={t('Delete my account')} variant="danger" icon="trash" onPress={remove} disabled={!online} loading={busy} />
      {!online ? <Text className="text-center text-xs text-np-text-muted">{t('Deleting your account needs an internet connection.')}</Text> : null}
      <Pressable onPress={() => WebBrowser.openBrowserAsync(LINKS.deleteAccount)} className="self-center py-1" accessibilityRole="link">
        <Text className="text-xs text-np-text-muted">{t('You can also delete it on the website')}</Text>
      </Pressable>
    </View>
  );
}
