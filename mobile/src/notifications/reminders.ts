import * as Notifications from 'expo-notifications';
import { Platform } from 'react-native';

import { kvGet, kvSet } from '@/db/database';
import { t } from '@/i18n';

/**
 * Daily reminders, scheduled on the phone so they arrive without internet:
 * one for the daily tasks and one to continue the journey, at hours the
 * learner picks. They are daily repeating, inexact notifications — no
 * "exact alarm" permission (Google Play reserves it for alarm clocks).
 *
 * The permission is asked only when the learner turns reminders on.
 */
export type ReminderSettings = { enabled: boolean; tasksHour: number; lessonHour: number };

export const DEFAULT_REMINDERS: ReminderSettings = { enabled: false, tasksHour: 8, lessonHour: 19 };

/** The hours offered, as on the web (App\Support\ReminderHours): 05:00–22:00. */
export const REMINDER_HOURS = Array.from({ length: 18 }, (_, i) => i + 5);

const CHANNEL = 'reminders';

Notifications.setNotificationHandler({
  handleNotification: async () => ({ shouldShowBanner: true, shouldShowList: true, shouldPlaySound: false, shouldSetBadge: false }),
});

export const getReminderSettings = () => kvGet<ReminderSettings>('reminders', DEFAULT_REMINDERS);

async function ensureChannel() {
  if (Platform.OS !== 'android') return;
  await Notifications.setNotificationChannelAsync(CHANNEL, {
    name: t('Reminders'),
    importance: Notifications.AndroidImportance.DEFAULT,
    vibrationPattern: [0, 200],
    lightColor: '#C59A3F',
  });
}

/** Asks for permission (Android 13+). Returns whether notifications may be shown. */
export async function askPermission(): Promise<boolean> {
  await ensureChannel();
  const current = await Notifications.getPermissionsAsync();
  if (current.granted) return true;
  if (!current.canAskAgain) return false;
  return (await Notifications.requestPermissionsAsync()).granted;
}

export async function permissionGranted() {
  return (await Notifications.getPermissionsAsync()).granted;
}

/** Saves the settings and (re)schedules. Returns false if the permission was refused. */
export async function saveReminders(settings: ReminderSettings): Promise<boolean> {
  if (settings.enabled && !(await askPermission())) {
    await kvSet('reminders', { ...settings, enabled: false });
    await Notifications.cancelAllScheduledNotificationsAsync();
    return false;
  }
  await kvSet('reminders', settings);
  await reschedule(settings);
  return true;
}

/** Rebuilds the schedule (also after a language change, so the text matches). */
export async function reschedule(settings?: ReminderSettings) {
  const s = settings ?? (await getReminderSettings());
  await Notifications.cancelAllScheduledNotificationsAsync();
  if (!s.enabled || !(await permissionGranted())) return;
  await ensureChannel();

  await Notifications.scheduleNotificationAsync({
    content: { title: t('Your daily tasks'), body: t('A few minutes for your prayers, adhkar and good habits today.'), data: { url: '/daily' } },
    trigger: { type: Notifications.SchedulableTriggerInputTypes.DAILY, hour: s.tasksHour, minute: 0, channelId: CHANNEL },
  });
  await Notifications.scheduleNotificationAsync({
    content: { title: t('Continue your journey'), body: t('Your next lesson is waiting. It only takes a few minutes.'), data: { url: '/journey' } },
    trigger: { type: Notifications.SchedulableTriggerInputTypes.DAILY, hour: s.lessonHour, minute: 30, channelId: CHANNEL },
  });
}
