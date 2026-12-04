import { CryptoDigestAlgorithm, digestStringAsync } from 'expo-crypto';
import type { SQLiteDatabase } from 'expo-sqlite';

import { api, ApiError, OfflineError, rawFetch } from '@/api/client';
import { db, kvGet, kvSet } from '@/db/database';
import { localeStore } from '@/i18n';
import { createStore } from '@/lib/store';
import { checkOnline, isWifi } from '@/net/network';

import { downloadMedia, freeSpace, loadMediaIndex, pendingMedia, removeUnusedMedia } from './media';
import { clearContentCache } from './repo';
import type { Manifest, MediaItem, MediaKind, PackageEntry } from './types';

/**
 * Downloads lesson content into the phone's database (first-run setup, and
 * later only the packages that changed). Every package is checked against
 * the SHA-256 in the manifest before it replaces what's on the phone, and
 * every file against its MD5. Work done is recorded as it happens, so an
 * interrupted run carries on where it stopped.
 */
export type InstallStep = 'manifest' | 'lessons' | 'media' | 'preparing' | 'done';
export type InstallProgress = { step: InstallStep; doneBytes: number; totalBytes: number };

export class StorageFullError extends Error {
  constructor(public neededBytes: number) {
    super('storage-full');
  }
}
export class ChecksumError extends Error {}

export const installProgress = createStore<InstallProgress | null>(null);

const SAFETY_MARGIN = 50 * 1024 * 1024;

type Settings = { downloadAllAudio: boolean; wifiOnly: boolean };
export const getDownloadSettings = () => kvGet<Settings>('download_settings', { downloadAllAudio: false, wifiOnly: true });
export const setDownloadSettings = (settings: Settings) => kvSet('download_settings', settings);

export async function fetchManifest(): Promise<Manifest> {
  return api<Manifest>('/content/manifest', { auth: false, query: { locale: localeStore.get() } });
}

export const installedVersion = () => kvGet<string | null>('content_version', null);
export const isSetupDone = () => kvGet<boolean>('setup_done', false);

/**
 * mode "setup": everything needed to start, with the first unit's recordings.
 * mode "update": changed packages and their pictures, in the background.
 */
export async function install(mode: 'setup' | 'update', onProgress: (p: InstallProgress) => void = () => {}): Promise<Manifest> {
  const report = (p: InstallProgress) => {
    installProgress.set(p);
    onProgress(p);
  };
  report({ step: 'manifest', doneBytes: 0, totalBytes: 0 });

  const database = await db();
  let manifest = await fetchManifest();
  const installed = new Map(
    (await database.getAllAsync<{ id: string; installed_checksum: string | null }>('SELECT id, installed_checksum FROM packages')).map((row) => [row.id, row.installed_checksum]),
  );
  const changed = manifest.packages.filter((entry) => installed.get(entry.id) !== entry.checksum);
  const settings = await getDownloadSettings();

  let doneBytes = 0;
  let totalBytes = changed.reduce((sum, entry) => sum + entry.bytes, 0);
  report({ step: 'lessons', doneBytes, totalBytes });

  for (const entry of changed) {
    let body: string;
    try {
      body = await downloadPackage(entry);
    } catch (error) {
      if (!(error instanceof ChecksumError)) throw error;
      // Content changed on the server between the manifest and the package: start from a fresh manifest.
      manifest = await fetchManifest();
      const fresh = manifest.packages.find((p) => p.id === entry.id);
      if (!fresh) continue;
      body = await downloadPackage(fresh);
      Object.assign(entry, fresh);
    }
    await savePackage(database, entry, JSON.parse(body), manifest, settings);
    doneBytes += entry.bytes;
    report({ step: 'lessons', doneBytes, totalBytes });
  }

  await removeMissingPackages(database, manifest);
  // The journeys' places in the list, as the server has them now (a journey can move without changing).
  for (const entry of manifest.packages) {
    if (entry.kind === 'path') await database.runAsync('UPDATE paths SET ord = ? WHERE package_id = ?', entry.order, entry.id);
  }
  await kvSet('first_unit', manifest.first_unit);

  // Pictures (and in setup, the first unit's recordings).
  const files = await pendingMedia();
  const needed = files.reduce((sum, row) => sum + row.bytes, 0);
  if (needed > 0 && freeSpace() < needed + SAFETY_MARGIN) throw new StorageFullError(needed);
  totalBytes += needed;
  report({ step: 'media', doneBytes, totalBytes });

  for (const row of files) {
    // Updates in the background: big recordings wait for Wi-Fi when the learner asked for that.
    if (mode === 'update' && row.kind !== 'image' && settings.wifiOnly && !isWifi()) continue;
    try {
      await downloadMedia(row, (delta) => {
        doneBytes += delta;
        report({ step: 'media', doneBytes, totalBytes });
      });
    } catch (error) {
      // Connection gone: stop here; the next run carries on with this file.
      if (!(await checkOnline())) throw new OfflineError();
      // One file failing (bad checksum, server hiccup) doesn't stop setup; it is retried next time.
    }
  }

  report({ step: 'preparing', doneBytes: totalBytes, totalBytes });
  await removeUnusedMedia();
  await loadMediaIndex();
  clearContentCache();
  await kvSet('content_version', manifest.version);
  await kvSet('content_locale', manifest.locale);
  await kvSet('content_checked_at', Date.now());
  if (mode === 'setup') await kvSet('setup_done', true);
  report({ step: 'done', doneBytes: totalBytes, totalBytes });
  installProgress.set(null);
  return manifest;
}

/** The package text, checked against the manifest's SHA-256. */
async function downloadPackage(entry: PackageEntry): Promise<string> {
  const response = await rawFetch(entry.url, { headers: { Accept: 'application/json' }, timeoutMs: 60000 });
  if (!response.ok) throw new ApiError(`HTTP ${response.status}`, response.status, null);
  const body = await response.text();
  const hash = await digestStringAsync(CryptoDigestAlgorithm.SHA256, body);
  if ('sha256:' + hash !== entry.checksum) throw new ChecksumError(entry.id);
  return body;
}

/**
 * Files downloaded automatically are kept small so setup is quick on mobile data.
 * Anything bigger streams when online and has a "Save for offline" button where it plays.
 */
export const AUTO_MAX_IMAGE_BYTES = 3 * 1024 * 1024;
export const AUTO_MAX_RECORDING_BYTES = 5 * 1024 * 1024;

function wantedNow(item: MediaItem, packageId: string, manifest: Manifest, settings: Settings): boolean {
  if (item.kind === 'image') return item.bytes <= AUTO_MAX_IMAGE_BYTES;
  if (item.kind === 'file') return false; // PDFs open online
  if (item.kind === 'audio' && settings.downloadAllAudio) return true; // the learner asked for all audio, size shown
  const firstUnit = manifest.first_unit && manifest.first_unit.package === packageId && manifest.first_unit.level_id === item.level_id;
  return !!firstUnit && item.bytes <= AUTO_MAX_RECORDING_BYTES;
}

async function savePackage(database: SQLiteDatabase, entry: PackageEntry, data: any, manifest: Manifest, settings: Settings) {
  await database.withTransactionAsync(async () => {
    if (entry.kind === 'path') {
      await database.runAsync('DELETE FROM paths WHERE package_id = ?', entry.id);
      await database.runAsync('DELETE FROM lessons WHERE package_id = ?', entry.id);
      await database.runAsync('INSERT OR REPLACE INTO paths (id, package_id, ord, json) VALUES (?, ?, ?, ?)', data.path.id, entry.id, entry.order, JSON.stringify(data.path));
      let ord = 0;
      for (const lesson of data.lessons) {
        await database.runAsync(
          'INSERT OR REPLACE INTO lessons (id, package_id, path_id, level_id, ord, json) VALUES (?, ?, ?, ?, ?, ?)',
          lesson.id,
          entry.id,
          data.path.id,
          lesson.level?.id ?? null,
          ord++,
          JSON.stringify(lesson),
        );
      }
    } else if (entry.kind === 'core') {
      await database.runAsync('DELETE FROM guides');
      let ord = 0;
      for (const guide of data.guides) {
        await database.runAsync('INSERT OR REPLACE INTO guides (slug, id, ord, json) VALUES (?, ?, ?, ?)', guide.slug, guide.id, ord++, JSON.stringify(guide));
      }
      for (const key of ['checklist_items', 'badges', 'cities', 'pages', 'announcements', 'features', 'support', 'guide_categories', 'daily_reminders']) {
        await database.runAsync('INSERT OR REPLACE INTO core (key, json) VALUES (?, ?)', key, JSON.stringify(data[key] ?? null));
      }
    } else if (entry.kind === 'search') {
      await database.runAsync('INSERT OR REPLACE INTO core (key, json) VALUES (?, ?)', 'search_index', JSON.stringify(data.search_index));
    }

    // Files this package uses: new ones wait to be downloaded, changed ones download again.
    const refs = new Set<string>();
    for (const item of data.media as MediaItem[]) {
      refs.add(item.ref);
      await database.runAsync(
        `INSERT INTO media (ref, url, kind, bytes, md5, package_id, level_id, wanted) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
         ON CONFLICT(ref) DO UPDATE SET url = excluded.url, kind = excluded.kind, bytes = excluded.bytes, package_id = excluded.package_id,
           level_id = excluded.level_id, wanted = MAX(media.wanted, excluded.wanted),
           status = CASE WHEN media.md5 = excluded.md5 THEN media.status ELSE 'pending' END,
           local = CASE WHEN media.md5 = excluded.md5 THEN media.local ELSE NULL END,
           md5 = excluded.md5`,
        item.ref,
        item.url,
        item.kind,
        item.bytes,
        item.md5,
        entry.id,
        item.level_id,
        wantedNow(item, entry.id, manifest, settings) ? 1 : 0,
      );
    }
    const old = await database.getAllAsync<{ ref: string }>('SELECT ref FROM media WHERE package_id = ?', entry.id);
    for (const row of old) if (!refs.has(row.ref)) await database.runAsync('DELETE FROM media WHERE ref = ?', row.ref);

    await database.runAsync(
      'INSERT OR REPLACE INTO packages (id, kind, title, ord, checksum, bytes, installed_checksum) VALUES (?, ?, ?, ?, ?, ?, ?)',
      entry.id,
      entry.kind,
      entry.title,
      entry.order,
      entry.checksum,
      entry.bytes,
      entry.checksum,
    );
  });
}

/** A journey taken off the server (unpublished) disappears from the phone too. */
async function removeMissingPackages(database: SQLiteDatabase, manifest: Manifest) {
  const keep = new Set(manifest.packages.map((p) => p.id));
  const rows = await database.getAllAsync<{ id: string }>('SELECT id FROM packages');
  for (const { id } of rows) {
    if (keep.has(id)) continue;
    await database.withTransactionAsync(async () => {
      for (const table of ['paths', 'lessons', 'media', 'packages']) {
        await database.runAsync(`DELETE FROM ${table} WHERE ${table === 'packages' ? 'id' : 'package_id'} = ?`, id);
      }
    });
  }
}

// --- "Download all audio" (Settings) ------------------------------------------

/** Total size of the recordings, and how much of it is already on the phone. */
export async function recordingSizes(kind: MediaKind = 'audio') {
  const rows = await (await db()).getAllAsync<{ bytes: number; status: string }>('SELECT bytes, status FROM media WHERE kind = ?', kind);
  const total = rows.reduce((sum, row) => sum + row.bytes, 0);
  const downloaded = rows.filter((row) => row.status === 'done').reduce((sum, row) => sum + row.bytes, 0);
  return { total, downloaded, count: rows.length };
}

/** Marks every recording as wanted and downloads them (Wi-Fi only when the setting says so). */
export async function downloadAllAudio(onProgress: (done: number, total: number) => void, shouldStop: () => boolean = () => false) {
  const database = await db();
  await database.runAsync("UPDATE media SET wanted = 1 WHERE kind = 'audio'");
  const files = await pendingMedia(['audio']);
  const total = files.reduce((sum, row) => sum + row.bytes, 0);
  if (total > 0 && freeSpace() < total + SAFETY_MARGIN) throw new StorageFullError(total);
  let done = 0;
  for (const row of files) {
    if (shouldStop()) break;
    try {
      await downloadMedia(row, (delta) => {
        done += delta;
        onProgress(done, total);
      });
    } catch {
      if (!(await checkOnline())) throw new OfflineError();
    }
  }
  await loadMediaIndex();
}

export async function firstUnitRefs(): Promise<Set<string>> {
  const unit = await kvGet<Manifest['first_unit']>('first_unit', null);
  if (!unit) return new Set();
  const rows = await (await db()).getAllAsync<{ ref: string }>('SELECT ref FROM media WHERE package_id = ? AND level_id = ?', unit.package, unit.level_id);
  return new Set(rows.map((row) => row.ref));
}
