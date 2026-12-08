import type { SQLiteDatabase } from 'expo-sqlite';

import { getChecklistItems, getLesson, getLessonIndex } from '@/content/repo';
import type { ChecklistItem, Comment, LearnerState, Notice, Popup, Post, ServerUser, Stats } from '@/content/types';
import { db, kvGet, kvSet } from '@/db/database';
import { exclusive } from '@/lib/lock';
import { bumpData, createStore } from '@/lib/store';
import { listQueue, type QueuedEvent } from '@/sync/queue';

import { addDays, dayOf, setLearnerTimezone, today } from './day';
import { grade, type Answer } from './quiz';

/**
 * The learner's data on the phone: progress, daily ticks, own habits, points
 * and streak. After every sync the server's copy replaces it and the actions
 * still waiting in the queue are applied on top (replay), so the screen always
 * shows what the learner did, even before the server has heard of it.
 *
 * The rules mirror the server (GamificationService, LearnerActions); the
 * server's numbers win at the next sync.
 */
const EMPTY_STATS: Stats = { points_total: 0, gems_total: 0, current_streak_days: 0, longest_streak_days: 0, last_activity_date: null };

export const statsStore = createStore<Stats>(EMPTY_STATS);
export const userStore = createStore<ServerUser | null>(null);
/** Gifts and messages from the team, newest first (from every sync). */
export const noticesStore = createStore<Notice[]>([]);
/** Pop-ups still to show (until the learner taps OK). */
export const popupsStore = createStore<Popup[]>([]);
/** Parts of the app the team switched on or off in the admin. */
export const featuresStore = createStore<{ mentors?: boolean; chat?: boolean }>({});

export async function loadLearner() {
  statsStore.set(await kvGet<Stats>('stats', EMPTY_STATS));
  userStore.set(await kvGet<ServerUser | null>('user', null));
  noticesStore.set(await kvGet<Notice[]>('notices', []));
  popupsStore.set(await kvGet<Popup[]>('popups', []));
  featuresStore.set(await kvGet<{ mentors?: boolean; chat?: boolean }>('features_live', {}));
  setLearnerTimezone(await kvGet<string | undefined>('timezone', undefined));
}

/** Streak as it stands today: a missed day shows 0 (as on the web). */
export function currentStreak(stats: Stats): number {
  const last = stats.last_activity_date;
  return last !== null && last >= addDays(today(), -1) ? stats.current_streak_days : 0;
}

// --- Applying one action to the local data ------------------------------------

type Effects = { stats: Stats };

const gemsFor = (points: number) => Math.max(1, Math.floor(points / 2));

function award(fx: Effects, points: number, day: string) {
  fx.stats = { ...fx.stats, points_total: fx.stats.points_total + points, gems_total: fx.stats.gems_total + gemsFor(points) };
  recordActivity(fx, day);
}

function revoke(fx: Effects, points: number) {
  fx.stats = {
    ...fx.stats,
    points_total: Math.max(0, fx.stats.points_total - points),
    gems_total: Math.max(0, fx.stats.gems_total - gemsFor(points)),
  };
}

function recordActivity(fx: Effects, day: string) {
  const last = fx.stats.last_activity_date;
  if (last !== null && last >= day) return;
  const streak = last === addDays(day, -1) ? fx.stats.current_streak_days + 1 : 1;
  fx.stats = { ...fx.stats, current_streak_days: streak, longest_streak_days: Math.max(streak, fx.stats.longest_streak_days), last_activity_date: day };
}

async function habitIdForClient(database: SQLiteDatabase, clientId: string): Promise<number | null> {
  const row = await database.getFirstAsync<{ id: number }>('SELECT id FROM habits WHERE client_id = ?', clientId);
  return row?.id ?? null;
}

async function itemPoints(database: SQLiteDatabase, itemId: number): Promise<number> {
  const shared = (await getChecklistItems()).find((item) => item.id === itemId);
  if (shared) return shared.points;
  const habit = await database.getFirstAsync<{ json: string }>('SELECT json FROM habits WHERE id = ?', itemId);
  return habit ? (JSON.parse(habit.json) as ChecklistItem).points : 5;
}

/** A temporary id for a habit made offline (negative, so it never clashes with the server's ids). */
const tempHabitId = (clientId: string) => -(parseInt(clientId.replace(/[^0-9a-f]/gi, '').slice(0, 7), 16) || 1);

async function apply(database: SQLiteDatabase, event: QueuedEvent, fx: Effects) {
  const p = event.payload;
  const day = dayOf(new Date(event.at));

  switch (event.type) {
    case 'lesson.complete': {
      const row = await database.getFirstAsync<{ completed_at: string | null }>('SELECT completed_at FROM progress WHERE lesson_id = ?', p.lesson_id);
      if (row?.completed_at) {
        recordActivity(fx, day); // reading it again still counts for today
        return;
      }
      await database.runAsync(
        'INSERT INTO progress (lesson_id, completed_at) VALUES (?, ?) ON CONFLICT(lesson_id) DO UPDATE SET completed_at = excluded.completed_at',
        p.lesson_id,
        event.at,
      );
      const lesson = (await getLessonIndex()).find((l) => l.id === p.lesson_id);
      award(fx, lesson?.points ?? 10, day);
      return;
    }
    case 'quiz.submit': {
      const lesson = await getLesson(p.lesson_id);
      if (!lesson?.quiz) return;
      const answers: Record<number, Answer> = Object.fromEntries((p.answers as { question_id: number; answer: Answer }[]).map((a) => [a.question_id, a.answer]));
      const result = grade(lesson, answers);
      const row = await database.getFirstAsync<{ completed_at: string | null; quiz_passed: number }>(
        'SELECT completed_at, quiz_passed FROM progress WHERE lesson_id = ?',
        p.lesson_id,
      );
      const alreadyPassed = !!row?.quiz_passed;
      await database.runAsync(
        `INSERT INTO progress (lesson_id, completed_at, quiz_score_percent, quiz_passed, quiz_answers) VALUES (?, ?, ?, ?, ?)
         ON CONFLICT(lesson_id) DO UPDATE SET completed_at = excluded.completed_at, quiz_score_percent = excluded.quiz_score_percent, quiz_passed = excluded.quiz_passed, quiz_answers = excluded.quiz_answers`,
        p.lesson_id,
        row?.completed_at ?? (result.passed ? event.at : null),
        result.scorePercent,
        result.passed || alreadyPassed ? 1 : 0,
        JSON.stringify(answers),
      );
      if (result.passed && !alreadyPassed) award(fx, result.earnedPoints, day);
      else recordActivity(fx, day); // any attempt counts for today's streak
      return;
    }
    case 'checklist.set': {
      const itemId: number | null = p.item_id ?? (p.item_client_id ? await habitIdForClient(database, p.item_client_id) : null);
      if (itemId === null) return;
      const exists = await database.getFirstAsync('SELECT 1 FROM checklist_logs WHERE item_id = ? AND date = ?', itemId, p.date);
      if (p.completed && !exists) {
        await database.runAsync('INSERT INTO checklist_logs (item_id, date) VALUES (?, ?)', itemId, p.date);
        award(fx, await itemPoints(database, itemId), p.date);
      } else if (!p.completed && exists) {
        await database.runAsync('DELETE FROM checklist_logs WHERE item_id = ? AND date = ?', itemId, p.date);
        revoke(fx, await itemPoints(database, itemId));
      }
      return;
    }
    case 'lesson.read': {
      // Reading counts for the streak (no points), as on the server.
      recordActivity(fx, day);
      return;
    }
    case 'checklist.delete': {
      if (p.item_id) await database.runAsync('DELETE FROM habits WHERE id = ?', p.item_id);
      else if (p.item_client_id) await database.runAsync('DELETE FROM habits WHERE client_id = ?', p.item_client_id);
      return;
    }
    case 'popup.ack': {
      const popups = await kvGet<Popup[]>('popups', []);
      const left = popups.filter((popup) => popup.id !== p.popup_id);
      await kvSet('popups', left);
      popupsStore.set(left);
      return;
    }
    case 'checklist.create': {
      const id = tempHabitId(event.id);
      const habit: ChecklistItem = { id, slug: 'custom', type: 'habit', icon: 'star', is_custom: true, title: p.title, description: null, points: 5, read_url: null };
      await database.runAsync('INSERT OR REPLACE INTO habits (id, client_id, json) VALUES (?, ?, ?)', id, event.id, JSON.stringify(habit));
      return;
    }
    case 'post.like': {
      const row = await database.getFirstAsync<{ json: string }>('SELECT json FROM posts WHERE id = ?', p.post_id);
      if (!row) return;
      const post = JSON.parse(row.json) as Post;
      if (!!post.liked_by_me === !!p.liked) return;
      post.liked_by_me = !!p.liked;
      post.likes_count = Math.max(0, (post.likes_count ?? 0) + (p.liked ? 1 : -1));
      await database.runAsync('UPDATE posts SET json = ? WHERE id = ?', JSON.stringify(post), p.post_id);
      return;
    }
    case 'user.block': {
      const blocked = new Set(await kvGet<number[]>('blocked_user_ids', []));
      if (p.blocked) blocked.add(p.user_id);
      else blocked.delete(p.user_id);
      await kvSet('blocked_user_ids', [...blocked]);
      return;
    }
    default:
      // Posts, replies and reports have no local effect beyond the queue itself (shown as "waiting").
      return;
  }
}

/** Applies a new action on the phone (before it is queued for the server). */
export async function applyLocal(event: QueuedEvent) {
  const database = await db();
  const fx: Effects = { stats: statsStore.get() };
  await database.withTransactionAsync(async () => {
    await apply(database, event, fx);
  });
  await saveStats(fx.stats);
  bumpData();
}

async function saveStats(stats: Stats) {
  statsStore.set(stats);
  await kvSet('stats', stats);
}

// --- Taking the server's state ----------------------------------------------

export function replaceFromServer(state: LearnerState) {
  return exclusive(() => replaceNow(state));
}

async function replaceNow(state: LearnerState) {
  const database = await db();
  const fx: Effects = { stats: state.stats };
  const pending = await listQueue();
  // Pop-ups already answered on this phone but not yet sent stay hidden.
  const acked = new Set(pending.filter((e) => e.type === 'popup.ack').map((e) => e.payload.popup_id));
  await kvSet('popups', (state.popups ?? []).filter((popup) => !acked.has(popup.id)));

  await database.withTransactionAsync(async () => {
    await database.runAsync('DELETE FROM progress');
    for (const p of state.progress) {
      await database.runAsync(
        'INSERT INTO progress (lesson_id, completed_at, quiz_score_percent, quiz_passed, quiz_answers) VALUES (?, ?, ?, ?, ?)',
        p.lesson_id,
        p.completed_at,
        p.quiz_score_percent,
        p.quiz_passed ? 1 : 0,
        p.quiz_answers ? JSON.stringify(p.quiz_answers) : null,
      );
    }
    await database.runAsync('DELETE FROM checklist_logs');
    for (const log of state.checklist_logs) {
      await database.runAsync('INSERT OR IGNORE INTO checklist_logs (item_id, date) VALUES (?, ?)', log.item_id, log.date);
    }
    await database.runAsync('DELETE FROM habits');
    for (const habit of state.habits) {
      await database.runAsync('INSERT INTO habits (id, client_id, json) VALUES (?, NULL, ?)', habit.id, JSON.stringify(habit));
    }
    await database.runAsync("INSERT OR REPLACE INTO kv (key, value) VALUES ('blocked_user_ids', ?)", JSON.stringify(state.blocked_user_ids));

    // What the server hasn't seen yet still shows.
    for (const event of pending) await apply(database, event, fx);
  });

  setLearnerTimezone(state.timezone);
  await kvSet('timezone', state.timezone);
  await kvSet('user', state.user);
  await kvSet('badges_earned', state.badges.earned);
  await kvSet('my_posts', state.my_posts);
  await kvSet('my_comments', state.my_comments);
  userStore.set(state.user);
  await kvSet('notices', state.notices ?? []);
  await kvSet('features_live', state.features ?? {});
  noticesStore.set(state.notices ?? []);
  popupsStore.set(await kvGet<Popup[]>('popups', []));
  featuresStore.set(state.features ?? {});
  await saveStats(fx.stats);
  bumpData();
}

/** The account details after "Edit my details" was saved on the server. */
export async function saveUser(user: ServerUser) {
  await kvSet('user', user);
  userStore.set(user);
}

/** Removes everything personal (signing out, or another person signing in). Content stays. */
export function clearLearner() {
  return exclusive(clearNow);
}

async function clearNow() {
  const database = await db();
  await database.withTransactionAsync(async () => {
    for (const table of ['progress', 'checklist_logs', 'habits', 'sync_queue', 'posts']) await database.runAsync(`DELETE FROM ${table}`);
    await database.runAsync(
      "DELETE FROM kv WHERE key IN ('user', 'stats', 'badges_earned', 'my_posts', 'my_comments', 'blocked_user_ids', 'last_sync_at', 'owner_id', 'notices', 'popups', 'features_live', 'notices_alerted')",
    );
  });
  statsStore.set(EMPTY_STATS);
  userStore.set(null);
  noticesStore.set([]);
  popupsStore.set([]);
  bumpData();
}

// --- Reading -----------------------------------------------------------------

export type ProgressRow = { lesson_id: number; completed_at: string | null; quiz_score_percent: number | null; quiz_passed: number; quiz_answers: string | null };

export async function getProgress(): Promise<Map<number, ProgressRow>> {
  const rows = await (await db()).getAllAsync<ProgressRow>('SELECT * FROM progress');
  return new Map(rows.map((row) => [row.lesson_id, row]));
}

export async function getLogs(fromDay: string): Promise<{ item_id: number; date: string }[]> {
  return (await db()).getAllAsync('SELECT item_id, date FROM checklist_logs WHERE date >= ? ORDER BY date', fromDay);
}

export async function getHabits(): Promise<(ChecklistItem & { client_id: string | null })[]> {
  const rows = await (await db()).getAllAsync<{ json: string; client_id: string | null }>('SELECT json, client_id FROM habits ORDER BY id > 0 DESC, id');
  return rows.map((row) => ({ ...(JSON.parse(row.json) as ChecklistItem), client_id: row.client_id }));
}

export const getMyPosts = () => kvGet<Post[]>('my_posts', []);
export const getMyComments = () => kvGet<Comment[]>('my_comments', []);
export const getEarnedBadges = () => kvGet<{ id: number; earned_at: string }[]>('badges_earned', []);
export const getBlockedUserIds = () => kvGet<number[]>('blocked_user_ids', []);
