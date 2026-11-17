import { AppState } from 'react-native';

import { api, ApiError, getApiToken, OfflineError } from '@/api/client';
import { saveToken, sessionStore } from '@/auth/session';
import type { LearnerState } from '@/content/types';
import { kvGet, kvSet } from '@/db/database';
import { localeStore } from '@/i18n';
import { replaceFromServer } from '@/learner/local';
import { createStore } from '@/lib/store';
import { isOnline, startNetworkWatch } from '@/net/network';

import { listQueue, markAttempt, refreshPendingCount, removeFromQueue } from './queue';

/**
 * Sends the queue to POST /api/v1/sync and takes the server's state back.
 * Runs when the app starts, comes to the front, gets a connection back, after
 * each action (shortly), and every few minutes while open.
 */
type SyncAnswer = {
  results: { id: string; status: 'applied' | 'rejected'; duplicate?: boolean; message?: string }[];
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
      await kvSet('last_sync_at', Date.now());
      onContentVersion?.(answer.content_version);

      if (events.length < BATCH) break;
    }
    failures = 0;
    syncStatus.set({ running: false, lastAt: Date.now(), error: null });
  } catch (error) {
    syncStatus.set((s) => ({ ...s, running: false, error: error instanceof Error ? error.message : 'error' }));
    if (!(error instanceof OfflineError) && !(error instanceof ApiError && error.status === 401)) scheduleRetry();
  } finally {
    await refreshPendingCount();
  }
}

/** Server trouble: try again later, waiting longer each time (30 s … 30 min). */
function scheduleRetry() {
  failures++;
  if (retryTimer) clearTimeout(retryTimer);
  retryTimer = setTimeout(() => syncNow(), Math.min(30 * 60_000, 30_000 * 2 ** (failures - 1)));
}

let debounce: ReturnType<typeof setTimeout> | null = null;
/** After an action: sync soon, once the learner has stopped tapping. */
export function syncSoon() {
  if (debounce) clearTimeout(debounce);
  debounce = setTimeout(() => syncNow(), 3000);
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
  }, 5 * 60_000);
  refreshPendingCount();
  syncNow();
}

export const lastSyncAt = () => kvGet<number | null>('last_sync_at', null);
