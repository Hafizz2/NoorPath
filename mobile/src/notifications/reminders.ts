import Constants from 'expo-constants';
import * as Device from 'expo-device';
import * as Notifications from 'expo-notifications';
import { Platform } from 'react-native';

import { api } from '@/api/client';
import type { Notice, Stats } from '@/content/types';
import { kvGet, kvSet } from '@/db/database';
import { t } from '@/i18n';
import { addDays, today } from '@/learner/day';

/**
 * Daily reminders, scheduled on the phone so they arrive without internet:
 * one for the daily tasks and one to continue the journey, at hours the
 * learner picks. They are daily repeating, inexact notifications — no
 * "exact alarm" permission (Google Play reserves it for alarm clocks).
 *
 * The permission is asked once, the first time the app opens after signing
 * in (askOnFirstOpen), and again when the learner turns reminders on.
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
    lightColor: '#D4A85E',
  });
  // Gifts, messages and badges from the team (push): shown as a heads-up.
  await Notifications.setNotificationChannelAsync('messages', {
    name: t('Notifications'),
    importance: Notifications.AndroidImportance.HIGH,
    vibrationPattern: [0, 250],
    lightColor: '#D4A85E',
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

/**
 * The first time the app opens after signing in: ask for notifications, and
 * if the learner allows them, switch the daily reminders on (they can change
 * the hours or switch them off in Settings).
 */
export async function askOnFirstOpen() {
  if (await kvGet<boolean>('notifications_asked', false)) return;
  await kvSet('notifications_asked', true);
  if (!(await askPermission())) return;
  const settings = await getReminderSettings();
  if (!settings.enabled) await saveReminders({ ...settings, enabled: true });
  await registerForPush();
}

export async function permissionGranted() {
  return (await Notifications.getPermissionsAsync()).granted;
}

/** Saves the settings and (re)schedules. Returns false if the permission was refused. */
export async function saveReminders(settings: ReminderSettings): Promise<boolean> {
  if (settings.enabled && !(await askPermission())) {
    await kvSet('reminders', { ...settings, enabled: false });
    await cancelDaily();
    return false;
  }
  await kvSet('reminders', settings);
  await reschedule(settings);
  if (settings.enabled) registerForPush().catch(() => undefined);
  return true;
}

/** Rebuilds the schedule (also after a language change, so the text matches). */
export async function reschedule(settings?: ReminderSettings) {
  const s = settings ?? (await getReminderSettings());
  await cancelDaily();
  if (!s.enabled || !(await permissionGranted())) return;
  await ensureChannel();

  await Notifications.scheduleNotificationAsync({
    identifier: 'daily-tasks',
    content: { title: t('Your daily tasks'), body: t('A few minutes for your prayers, adhkar and good habits today.'), data: { url: '/daily' } },
    trigger: { type: Notifications.SchedulableTriggerInputTypes.DAILY, hour: s.tasksHour, minute: 0, channelId: CHANNEL },
  });
  await Notifications.scheduleNotificationAsync({
    identifier: 'daily-lesson',
    content: { title: t('Continue your journey'), body: t('Your next lesson is waiting. It only takes a few minutes.'), data: { url: '/journey' } },
    trigger: { type: Notifications.SchedulableTriggerInputTypes.DAILY, hour: s.lessonHour, minute: 30, channelId: CHANNEL },
  });
}

const cancel = (id: string) => Notifications.cancelScheduledNotificationAsync(id).catch(() => undefined);

async function cancelDaily() {
  await cancel('daily-tasks');
  await cancel('daily-lesson');
}

/** The evening hour (learner's time, UTC+3) for "your streak ends tonight". */
const STREAK_HOUR = 20;
const atLocal = (day: string, hour: number) => new Date(`${day}T${String(hour).padStart(2, '0')}:00:00+03:00`);

/**
 * "Your 5-day streak ends tonight": one notification, on the evening of the
 * day the streak would break (the day after the last activity). Planned
 * again after every change, so it never fires once they have learned today.
 */
export async function scheduleStreakAlert(stats: Stats) {
  await cancel('streak-ending');
  const last = stats.last_activity_date;
  if (!last || stats.current_streak_days < 1 || !(await permissionGranted())) return;
  if (last !== today() && last !== addDays(today(), -1)) return; // already broken
  const when = atLocal(addDays(last, 1), STREAK_HOUR);
  if (when.getTime() <= Date.now()) return;
  // The streak tomorrow evening is the one they have now, if they keep it going today.
  const count = stats.current_streak_days;
  await ensureChannel();
  await Notifications.scheduleNotificationAsync({
    identifier: 'streak-ending',
    content: {
      title: t('Your :count-day streak ends tonight', { count }),
      body: t('Read one short lesson or answer a quiz before midnight to keep it.'),
      data: { url: '/journey' },
    },
    trigger: { type: Notifications.SchedulableTriggerInputTypes.DATE, date: when, channelId: CHANNEL },
  });
}

/**
 * A gift or message from the team that this phone hasn't announced yet shows
 * as a phone notification right away (tapping it opens the inbox). The
 * first time (a fresh sign-in) only remembers what is there.
 */
export async function announceNotices(notices: Notice[]) {
  const seen = await kvGet<string[] | null>('notices_alerted', null);
  const ids = notices.map((n) => n.id);
  await kvSet('notices_alerted', [...new Set([...(seen ?? []), ...ids])].slice(-200));
  // With push from the server working, the team's notices arrive that way instead.
  if (seen === null || (await kvGet<boolean>('push_registered', false)) || !(await permissionGranted())) return;
  const fresh = notices.filter((n) => !n.read && !seen.includes(n.id));
  await ensureChannel();
  for (const notice of fresh.slice(0, 3)) {
    await Notifications.scheduleNotificationAsync({
      content: { title: notice.title, body: notice.body, data: { url: '/inbox' } },
      trigger: null,
    });
  }
}
// --- Push from the server (gifts, messages, badges) --------------------------

/**
 * Registers this phone for push notifications from the Rihla team: an Expo
 * push token (delivered through Firebase Cloud Messaging on Android) sent to
 * POST /push/devices. Needs the notification permission and a build with
 * google-services.json; without them it quietly does nothing (the inbox and
 * the sync-time alerts still work).
 */
export async function registerForPush(): Promise<boolean> {
  try {
    if (!(await permissionGranted())) return false;
    await ensureChannel();
    const projectId = Constants.expoConfig?.extra?.eas?.projectId as string | undefined;
    const { data: token } = await Notifications.getExpoPushTokenAsync(projectId ? { projectId } : undefined);
    if (!token) return false;
    const saved = await kvGet<string | null>('push_token', null);
    await api('/push/devices', { method: 'POST', body: { token, platform: Platform.OS === 'ios' ? 'ios' : 'android', device_name: [Device.manufacturer, Device.modelName].filter(Boolean).join(' ').slice(0, 100) || null } });
    if (saved !== token) await kvSet('push_token', token);
    await kvSet('push_registered', true);
    return true;
  } catch {
    return false;
  }
}

/** Signing out: this phone stops getting that learner's notifications. */
export async function forgetPushToken() {
  const token = await kvGet<string | null>('push_token', null);
  if (token) await api('/push/devices', { method: 'DELETE', body: { token }, timeoutMs: 5000 }).catch(() => undefined);
  await kvSet('push_registered', false);
}
