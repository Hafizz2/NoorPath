import * as SQLite from 'expo-sqlite';

/**
 * The app's database on the phone. Lesson content (from the content
 * packages), the learner's progress, and the queue of actions waiting to be
 * sent to the server all live here, so everything works offline.
 *
 * Migrations run in order; PRAGMA user_version remembers how far we got.
 * Never edit a migration that has shipped — add a new one.
 */
const MIGRATIONS: string[] = [
  `
  CREATE TABLE kv (key TEXT PRIMARY KEY NOT NULL, value TEXT);

  CREATE TABLE packages (id TEXT PRIMARY KEY NOT NULL, kind TEXT NOT NULL, title TEXT, ord INTEGER NOT NULL DEFAULT 0,
    checksum TEXT, bytes INTEGER NOT NULL DEFAULT 0, installed_checksum TEXT);
  CREATE TABLE paths (id INTEGER PRIMARY KEY NOT NULL, package_id TEXT NOT NULL, ord INTEGER NOT NULL, json TEXT NOT NULL);
  CREATE TABLE lessons (id INTEGER PRIMARY KEY NOT NULL, package_id TEXT NOT NULL, path_id INTEGER NOT NULL, level_id INTEGER,
    ord INTEGER NOT NULL, json TEXT NOT NULL);
  CREATE INDEX lessons_path ON lessons (path_id, ord);
  CREATE TABLE guides (slug TEXT PRIMARY KEY NOT NULL, id INTEGER, ord INTEGER NOT NULL, json TEXT NOT NULL);
  CREATE TABLE core (key TEXT PRIMARY KEY NOT NULL, json TEXT NOT NULL);
  CREATE TABLE media (ref TEXT PRIMARY KEY NOT NULL, url TEXT NOT NULL, kind TEXT NOT NULL, bytes INTEGER NOT NULL,
    md5 TEXT NOT NULL, package_id TEXT NOT NULL, level_id INTEGER, local TEXT, status TEXT NOT NULL DEFAULT 'pending',
    attempts INTEGER NOT NULL DEFAULT 0, wanted INTEGER NOT NULL DEFAULT 0);
  CREATE INDEX media_status ON media (wanted, status);

  CREATE TABLE progress (lesson_id INTEGER PRIMARY KEY NOT NULL, completed_at TEXT, quiz_score_percent INTEGER,
    quiz_passed INTEGER NOT NULL DEFAULT 0);
  CREATE TABLE checklist_logs (item_id INTEGER NOT NULL, date TEXT NOT NULL, PRIMARY KEY (item_id, date));
  CREATE TABLE habits (id INTEGER PRIMARY KEY NOT NULL, client_id TEXT, json TEXT NOT NULL);

  CREATE TABLE sync_queue (id TEXT PRIMARY KEY NOT NULL, type TEXT NOT NULL, payload TEXT NOT NULL, at TEXT NOT NULL,
    created_at INTEGER NOT NULL, attempts INTEGER NOT NULL DEFAULT 0, last_error TEXT);

  CREATE TABLE posts (id INTEGER PRIMARY KEY NOT NULL, json TEXT NOT NULL, ord INTEGER NOT NULL DEFAULT 0, detail INTEGER NOT NULL DEFAULT 0);
  `,
  // 2: the learner's last quiz answers (JSON, question id → answer), for "Review".
  `ALTER TABLE progress ADD COLUMN quiz_answers TEXT;`,
];

let opening: Promise<SQLite.SQLiteDatabase> | null = null;

export function db(): Promise<SQLite.SQLiteDatabase> {
  return (opening ??= open());
}

async function open() {
  const database = await SQLite.openDatabaseAsync('rihla.db');
  await database.execAsync('PRAGMA journal_mode = WAL;');
  const row = await database.getFirstAsync<{ user_version: number }>('PRAGMA user_version');
  let version = row?.user_version ?? 0;
  while (version < MIGRATIONS.length) {
    const sql = MIGRATIONS[version];
    await database.withTransactionAsync(async () => {
      await database.execAsync(sql);
    });
    version++;
    await database.execAsync(`PRAGMA user_version = ${version}`);
  }
  return database;
}

// --- Small settings and values (stored as JSON) ----------------------------

export async function kvGet<T>(key: string, fallback: T): Promise<T> {
  const row = await (await db()).getFirstAsync<{ value: string | null }>('SELECT value FROM kv WHERE key = ?', key);
  if (!row || row.value === null) return fallback;
  try {
    return JSON.parse(row.value) as T;
  } catch {
    return fallback;
  }
}

export async function kvSet(key: string, value: unknown): Promise<void> {
  await (await db()).runAsync('INSERT OR REPLACE INTO kv (key, value) VALUES (?, ?)', key, JSON.stringify(value));
}

export async function kvDelete(...keys: string[]): Promise<void> {
  const database = await db();
  for (const key of keys) await database.runAsync('DELETE FROM kv WHERE key = ?', key);
}
