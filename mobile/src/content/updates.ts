import { AppState } from 'react-native';

import { kvGet } from '@/db/database';
import { createStore } from '@/lib/store';
import { isOnline } from '@/net/network';
import { setContentVersionListener } from '@/sync/engine';

import { install, installedVersion, isSetupDone } from './installer';

/**
 * Keeps lessons up to date in the background: when the server reports a new
 * content version (after a sync) or at most every 12 hours while the app is
 * open and online, download the packages that changed. Nothing is shown
 * except a small "Updating lessons…" note.
 */
const CHECK_EVERY_MS = 12 * 60 * 60 * 1000;

export const updating = createStore(false);

let running: Promise<void> | null = null;

export function updateContent(force = false): Promise<void> {
  if (running) return running;
  running = (async () => {
    if (!isOnline() || !(await isSetupDone())) return;
    const checkedAt = await kvGet<number>('content_checked_at', 0);
    if (!force && Date.now() - checkedAt < CHECK_EVERY_MS) return;
    updating.set(true);
    try {
      await install('update');
    } catch {
      // Offline or server trouble: the next check tries again.
    } finally {
      updating.set(false);
    }
  })().finally(() => {
    running = null;
  });
  return running;
}

let started = false;
export function startContentUpdates() {
  if (started) return;
  started = true;
  // The server tells us its content version with every sync.
  setContentVersionListener(async (version) => {
    if (version && version !== (await installedVersion())) updateContent(true);
  });
  AppState.addEventListener('change', (state) => {
    if (state === 'active') updateContent();
  });
  updateContent();
}
