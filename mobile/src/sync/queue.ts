import { randomUUID } from 'expo-crypto';

import { db } from '@/db/database';
import { createStore } from '@/lib/store';

/**
 * Every action the learner makes is written here first (and applied to the
 * local data straight away), then sent to POST /api/v1/sync when there is a
 * connection. Each event has its own UUID, so sending it twice is harmless:
 * the server applies it once.
 */
export type EventType =
  | 'lesson.complete'
  | 'lesson.read'
  | 'checklist.delete'
  | 'popup.ack'
  | 'quiz.submit'
  | 'checklist.set'
  | 'checklist.create'
  | 'post.create'
  | 'comment.create'
  | 'post.like'
  | 'report.create'
  | 'user.block';

export type QueuedEvent = { id: string; type: EventType; at: string; payload: Record<string, any> };

/** How many actions are waiting to be sent ("3 changes waiting to sync"). */
export const pendingCount = createStore(0);

export async function refreshPendingCount() {
  const row = await (await db()).getFirstAsync<{ n: number }>('SELECT COUNT(*) AS n FROM sync_queue');
  pendingCount.set(row?.n ?? 0);
}

export function makeEvent(type: EventType, payload: Record<string, any>): QueuedEvent {
  return { id: randomUUID(), type, at: new Date().toISOString(), payload };
}

export async function enqueue(event: QueuedEvent) {
  await (await db()).runAsync(
    'INSERT INTO sync_queue (id, type, payload, at, created_at) VALUES (?, ?, ?, ?, ?)',
    event.id,
    event.type,
    JSON.stringify(event.payload),
    event.at,
    Date.now(),
  );
  await refreshPendingCount();
}

export async function listQueue(limit = 1000): Promise<QueuedEvent[]> {
  const rows = await (await db()).getAllAsync<{ id: string; type: EventType; payload: string; at: string }>(
    'SELECT id, type, payload, at FROM sync_queue ORDER BY created_at, rowid LIMIT ?',
    limit,
  );
  return rows.map((row) => ({ id: row.id, type: row.type, at: row.at, payload: JSON.parse(row.payload) }));
}

export async function removeFromQueue(ids: string[]) {
  const database = await db();
  for (const id of ids) await database.runAsync('DELETE FROM sync_queue WHERE id = ?', id);
  await refreshPendingCount();
}

export async function markAttempt(ids: string[], error: string) {
  const database = await db();
  for (const id of ids) await database.runAsync('UPDATE sync_queue SET attempts = attempts + 1, last_error = ? WHERE id = ?', error, id);
}

export async function clearQueue() {
  await (await db()).runAsync('DELETE FROM sync_queue');
  await refreshPendingCount();
}
