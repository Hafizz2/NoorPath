import { useCallback, useState } from 'react';
import { Alert, AppState } from 'react-native';

import { api, ApiError, getApiToken, OfflineError } from '@/api/client';
import { saveToken, sessionStore } from '@/auth/session';
import type { LearnerState } from '@/content/types';
import { kvGet, kvSet } from '@/db/database';
import { localeStore, t } from '@/i18n';
import { replaceFromServer, statsStore } from '@/learner/local';
import { createStore } from '@/lib/store';
import { checkOnline, isOnline, startNetworkWatch } from '@/net/network';
import { announceNotices, scheduleStreakAlert } from '@/notifications/reminders';

import { listQueue, markAttempt, refreshPendingCount, removeFromQueue } from './queue';

/**
 * Sends the queue to POST /api/v1/sync and takes the server's state back.
 * Runs when the app starts (and right after signing in), comes to the front,
 * gets a connection back, after each action (within a second), when the
 * learner switches tabs, and every 90 seconds while open. A request that
 * fails on a flaky connection is tried again 15 seconds later.
 */
type SyncAnswer = {
  results: { id: string; type?: string; status: 'applied' | 'rejected'; duplicate?: boolean; message?: string }[];
  state: LearnerState;
  content_version: string;
  token?: string;
};

export const syncStatus = createStore<{ running: boolean; lastAt: number | null; error: string | null }>({ running: false, lastAt: null, error: null });

/** Called with the server's content version after each sync (content updates, Phase 6). */
let onContentVersion: ((version: string) => void) | null = null;
export const setContentVersionListener = (listener: (version: string) => void) => {
  onContentVersion = listener;
};

const BATCH = 100;
let running: Promise<void> | null = null;
let failures = 0;
let retryTimer: ReturnType<typeof setTimeout> | null = null;

export function syncNow(): Promise<void> {
  if (running) return running;
  running = run().finally(() => {
    running = null;
  });
  return running;
}

async function run() {
  if (sessionStore.get() !== 'signedIn' || !getApiToken() || !isOnline()) return;
  syncStatus.set((s) => ({ ...s, running: true, error: null }));
  try {
    // At least one round (also with an empty queue: it brings the server's state), then until empty.
    for (let round = 0; round < 20; round++) {
      const events = await listQueue(BATCH);
      let answer: SyncAnswer;
      try {
        answer = await api<SyncAnswer>('/sync', { method: 'POST', body: { events }, query: { locale: localeStore.get() }, timeoutMs: 45000 });
      } catch (error) {
        if (!(error instanceof OfflineError) && !(error instanceof ApiError && error.status === 401)) {
          await markAttempt(events.map((e) => e.id), error instanceof Error ? error.message : 'error');
        }
        throw error;
      }

      // Applied or refused for good: either way the server has answered for it.
      await removeFromQueue(answer.results.map((r) => r.id));
      if (answer.token) await saveToken(answer.token);
      await replaceFromServer(answer.state);
      tellRefused(answer.results);
      await kvSet('last_sync_at', Date.now());
      onContentVersion?.(answer.content_version);
      announceNotices(answer.state.notices ?? []).catch(() => undefined);

      if (events.length < BATCH) break;
    }
    failures = 0;
    syncStatus.set({ running: false, lastAt: Date.now(), error: null });
  } catch (error) {
    syncStatus.set((s) => ({ ...s, running: false, error: error instanceof Error ? error.message : 'error' }));
    if (error instanceof OfflineError) {
      // The phone says it's online but the request didn't get through (weak signal): try again soon.
      if (await checkOnline()) scheduleRetry(15_000);
    } else if (!(error instanceof ApiError && error.status === 401)) scheduleRetry();
  } finally {
    await refreshPendingCount();
  }
}

/**
 * Something the learner did that the server refused for good (e.g. an app
 * newer than the server, or a day too old to change): it disappears at this
 * sync, so say why instead of letting it vanish silently. Once per sync.
 */
const VISIBLE = new Set(['checklist.create', 'checklist.delete', 'post.create', 'comment.create', 'report.create']);
function tellRefused(results: SyncAnswer['results']) {
  const refused = results.find((r) => r.status === 'rejected' && !r.duplicate && r.type && VISIBLE.has(r.type));
  if (refused) Alert.alert(t('Not saved'), refused.message || t('Something went wrong on our side. Please try again later.'));
}

/** Server trouble: try again later, waiting longer each time (30 s … 30 min), or after `delay`. */
function scheduleRetry(delay?: number) {
  if (retryTimer) clearTimeout(retryTimer);
  if (delay === undefined) failures++;
  retryTimer = setTimeout(() => syncNow(), delay ?? Math.min(30 * 60_000, 30_000 * 2 ** (failures - 1)));
}

let debounce: ReturnType<typeof setTimeout> | null = null;
/** After an action: sync soon, once the learner has stopped tapping. */
export function syncSoon() {
  if (debounce) clearTimeout(debounce);
  debounce = setTimeout(() => syncNow(), 1000);
}

/** A screen came into view: bring fresh data if the last sync is more than 20 seconds old. */
export function syncIfStale() {
  const last = syncStatus.get().lastAt;
  if (!last || Date.now() - last > 20_000) syncNow();
}

let started = false;
export function startSync() {
  if (started) return;
  started = true;
  startNetworkWatch(() => syncNow());
  AppState.addEventListener('change', (state) => {
    if (state === 'active') syncNow();
  });
  setInterval(() => {
    if (AppState.currentState === 'active') syncNow();
  }, 90_000);
  // "Your streak ends tonight" is planned again whenever the numbers change.
  let planned: ReturnType<typeof setTimeout> | null = null;
  const plan = () => {
    if (planned) clearTimeout(planned);
    planned = setTimeout(() => scheduleStreakAlert(statsStore.get()).catch(() => undefined), 1500);
  };
  statsStore.subscribe(plan);
  plan();
  refreshPendingCount();
  syncNow();
}

export const lastSyncAt = () => kvGet<number | null>('last_sync_at', null);

/** Pull-to-refresh on a screen: sync now (send what's waiting, bring the server's latest). */
export function useSyncRefresh() {
  const [refreshing, setRefreshing] = useState(false);
  const onRefresh = useCallback(async () => {
    setRefreshing(true);
    try {
      await syncNow();
    } finally {
      setRefreshing(false);
    }
  }, []);
  return { refreshing, onRefresh };
}
