import { Directory, DownloadTask, File, Paths, type DownloadPauseState } from 'expo-file-system';
import { AppState } from 'react-native';

import { db, kvDelete, kvGet, kvSet } from '@/db/database';
import { createStore } from '@/lib/store';

import type { MediaKind } from './types';

/**
 * Pictures, recordings and videos on the phone. Each file is named by its MD5
 * (the same file used twice is stored once; a changed file gets a new name),
 * downloaded to "<name>.part", checked against the MD5 from the package, and
 * only then given its real name.
 *
 * Resuming: the media table remembers which files are done, so an interrupted
 * setup carries on with the next missing file. A file being downloaded when
 * the app goes to the background is paused and its position saved, so it
 * continues from that byte instead of from the start.
 */
const dir = new Directory(Paths.document, 'media');

export type MediaRow = {
  ref: string;
  url: string;
  kind: MediaKind;
  bytes: number;
  md5: string;
  package_id: string;
  level_id: number | null;
  local: string | null;
  status: 'pending' | 'done' | 'failed';
  attempts: number;
  wanted: number;
};

/** ref (as written in lesson JSON) → local file URI, for every file already on the phone. */
let localIndex = new Map<string, string>();
export const mediaVersion = createStore(0);

export async function loadMediaIndex() {
  const rows = await (await db()).getAllAsync<{ ref: string; local: string }>("SELECT ref, local FROM media WHERE status = 'done' AND local IS NOT NULL");
  localIndex = new Map(rows.map((row) => [row.ref, row.local]));
  mediaVersion.set((v) => v + 1);
}

/** The local copy of a file if it was downloaded, otherwise null. */
export const localMedia = (ref: string | null | undefined): string | null => (ref ? (localIndex.get(ref) ?? null) : null);

const extension = (url: string) => {
  const match = /\.([a-z0-9]{2,5})(?:\?|#|$)/i.exec(url);
  return match ? '.' + match[1].toLowerCase() : '';
};

const fileFor = (row: Pick<MediaRow, 'md5' | 'url'>) => new File(dir, row.md5 + extension(row.url));

class ChecksumError extends Error {}

/** Active downloads, so they can be paused when the app goes to the background. */
const active = new Map<string, DownloadTask>();

AppState.addEventListener('change', (state) => {
  if (state !== 'background') return;
  for (const [ref, task] of active) {
    task
      .pauseAsync()
      .then(() => kvSet('dl:' + ref, task.savable()))
      .catch(() => undefined);
  }
});

/**
 * Downloads one file (resuming a paused one), checks its MD5 and records it.
 * onBytes(n) reports progress in bytes written since the last call.
 */
export async function downloadMedia(row: MediaRow, onBytes: (delta: number) => void = () => {}): Promise<void> {
  if (!dir.exists) dir.create({ intermediates: true, idempotent: true });
  const target = fileFor(row);
  const database = await db();

  // Already here (e.g. the same picture in two lessons, or an earlier run).
  if (target.exists && target.md5 === row.md5) {
    await markDone(row, target.uri);
    onBytes(row.bytes);
    return;
  }

  const part = new File(dir, target.name + '.part');
  let reported = 0;
  const report = ({ bytesWritten }: { bytesWritten: number }) => {
    if (bytesWritten > reported) {
      onBytes(bytesWritten - reported);
      reported = bytesWritten;
    }
  };

  const saved = await kvGet<DownloadPauseState | null>('dl:' + row.ref, null);
  const task = saved && part.exists ? DownloadTask.fromSavable(saved, { onProgress: report }) : File.createDownloadTask(row.url, part, { onProgress: report });
  active.set(row.ref, task);

  try {
    const result = saved && part.exists ? await task.resumeAsync() : await task.downloadAsync();
    if (!result) return; // paused (app went to the background): continues next time

    await kvDelete('dl:' + row.ref);
    if (part.md5 !== row.md5) {
      part.delete();
      throw new ChecksumError(`checksum mismatch: ${row.ref}`);
    }
    if (target.exists) target.delete();
    part.moveSync(target);
    if (reported < row.bytes) onBytes(row.bytes - reported);
    await markDone(row, target.uri);
  } catch (error) {
    await database.runAsync("UPDATE media SET attempts = attempts + 1, status = CASE WHEN attempts + 1 >= 3 THEN 'failed' ELSE 'pending' END WHERE ref = ?", row.ref);
    if (!(error instanceof ChecksumError)) await kvDelete('dl:' + row.ref);
    throw error;
  } finally {
    active.delete(row.ref);
    task.release();
  }
}

async function markDone(row: MediaRow, uri: string) {
  await (await db()).runAsync("UPDATE media SET status = 'done', local = ?, attempts = 0 WHERE ref = ?", uri, row.ref);
  localIndex.set(row.ref, uri);
  mediaVersion.set((v) => v + 1);
}

/** What the phone knows about one file (size, whether it's downloaded), or null for files from elsewhere. */
export async function mediaRow(ref: string): Promise<MediaRow | null> {
  return (await db()).getFirstAsync<MediaRow>('SELECT * FROM media WHERE ref = ?', ref);
}

/** "Save for offline" on a big recording or video: download just this one file now. */
export async function saveForOffline(ref: string, onBytes?: (delta: number) => void): Promise<void> {
  const row = await mediaRow(ref);
  if (!row) return;
  await (await db()).runAsync('UPDATE media SET wanted = 1, attempts = 0 WHERE ref = ?', ref);
  await downloadMedia({ ...row, wanted: 1 }, onBytes);
}

/** Wanted files not on the phone yet (failed ones get another go each run). */
export async function pendingMedia(kinds?: MediaKind[]): Promise<MediaRow[]> {
  const rows = await (await db()).getAllAsync<MediaRow>("SELECT * FROM media WHERE wanted = 1 AND status != 'done' ORDER BY kind = 'image' DESC, package_id, level_id, ref");
  return kinds ? rows.filter((row) => kinds.includes(row.kind)) : rows;
}

/** Deletes files no package uses any more (after a content update). */
export async function removeUnusedMedia() {
  if (!dir.exists) return;
  const used = new Set(
    (await (await db()).getAllAsync<{ local: string }>("SELECT local FROM media WHERE local IS NOT NULL")).map((row) => row.local),
  );
  for (const entry of dir.list()) {
    if (entry instanceof File && !entry.name.endsWith('.part') && !used.has(entry.uri)) entry.delete();
  }
}

/** Removes downloaded audio and video (Settings → Remove downloaded audio), keeping the first unit's. */
export async function removeDownloadedRecordings(keepRefs: Set<string>) {
  const database = await db();
  const rows = await database.getAllAsync<MediaRow>("SELECT * FROM media WHERE kind IN ('audio', 'video') AND status = 'done'");
  for (const row of rows) {
    if (keepRefs.has(row.ref) || !row.local) continue;
    const file = new File(row.local);
    if (file.exists) file.delete();
    await database.runAsync("UPDATE media SET status = 'pending', local = NULL, wanted = 0 WHERE ref = ?", row.ref);
    localIndex.delete(row.ref);
  }
  mediaVersion.set((v) => v + 1);
}

export const freeSpace = () => Paths.availableDiskSpace;
