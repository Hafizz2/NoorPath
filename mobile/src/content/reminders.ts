import { today } from '@/learner/day';

import { getDailyReminders } from './repo';
import type { DailyReminder } from './types';

/**
 * Days since 1970-01-01, wrapped to the list — the same formula as the
 * server's DailyReminders::indexFor(), so the phone and the website show
 * the same reminder on the same day, with or without internet.
 */
export function reminderIndex(day: string, count: number): number {
  if (count <= 0) return 0;
  const [y, m, d] = day.split('-').map(Number);
  return Math.floor(Date.UTC(y, m - 1, d) / 86400000) % count;
}

export async function todaysReminder(): Promise<DailyReminder | null> {
  const all = await getDailyReminders();
  return all.length ? all[reminderIndex(today(), all.length)] : null;
}
