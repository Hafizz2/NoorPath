import { db } from '@/db/database';
import { createStore } from '@/lib/store';

import type { Badge, ChecklistItem, DailyReminder, Guide, Lesson, PathData, SearchIndex } from './types';

/**
 * Reading lesson content from the phone's database. Parsed rows are kept in
 * memory; installing new content clears them (contentVersion changes, and
 * screens re-read).
 */
export const contentVersion = createStore(0);

const cache = new Map<string, unknown>();

export function clearContentCache() {
  cache.clear();
  contentVersion.set((v) => v + 1);
}

async function cached<T>(key: string, load: () => Promise<T>): Promise<T> {
  if (cache.has(key)) return cache.get(key) as T;
  const value = await load();
  cache.set(key, value);
  return value;
}

const parse = <T>(row: { json: string } | null | undefined): T | null => (row ? (JSON.parse(row.json) as T) : null);

export const getPaths = () =>
  cached('paths', async () => {
    const rows = await (await db()).getAllAsync<{ json: string }>('SELECT json FROM paths ORDER BY ord, id');
    return rows.map((row) => JSON.parse(row.json) as PathData);
  });

export const getPath = async (id: number) => (await getPaths()).find((p) => p.id === id) ?? null;

export const getLesson = (id: number) =>
  cached(`lesson:${id}`, async () => parse<Lesson>(await (await db()).getFirstAsync<{ json: string }>('SELECT json FROM lessons WHERE id = ?', id)));

/** Every lesson in journey order: [{id, pathId, levelId, points, title}], for progress and "continue". */
export const getLessonIndex = () =>
  cached('lesson-index', async () => {
    const paths = await getPaths();
    return paths.flatMap((path) =>
      path.levels.flatMap((level) =>
        level.lessons.map((lesson) => ({ id: lesson.id, pathId: path.id, levelId: level.id, points: lesson.points, title: lesson.title, hasQuiz: !!lesson.has_quiz })),
      ),
    );
  });

export const getGuides = () =>
  cached('guides', async () => {
    const rows = await (await db()).getAllAsync<{ json: string }>('SELECT json FROM guides ORDER BY ord');
    return rows.map((row) => JSON.parse(row.json) as Guide);
  });

export const getGuide = async (slug: string) => (await getGuides()).find((g) => g.slug === slug) ?? null;

async function core<T>(key: string, fallback: T): Promise<T> {
  return cached(`core:${key}`, async () => parse<T>(await (await db()).getFirstAsync<{ json: string }>('SELECT json FROM core WHERE key = ?', key)) ?? fallback);
}

export const getChecklistItems = () => core<ChecklistItem[]>('checklist_items', []);
export const getBadges = () => core<Badge[]>('badges', []);
export const getCities = () => core<{ id: number; name: string }[]>('cities', []);
export const getPages = () => core<{ slug: string; title: string; content: any[] }[]>('pages', []);
export const getDailyReminders = () => core<DailyReminder[]>('daily_reminders', []);
export const getAnnouncements = () => core<{ id: number; title: string; image: string | null; caption: string | null; published_at: string }[]>('announcements', []);
export const getFeatures = () => core<{ community_replies?: boolean }>('features', {});
/** Help & support contacts, edited by the team in the admin (Settings → Help & support). */
export const getSupport = () =>
  core<{ telegram: string | null; telegram_url: string | null; phone: string | null; phone_url: string | null }>('support', { telegram: null, telegram_url: null, phone: null, phone_url: null });
export const getGuideCategories = () => core<{ key: string; label: string }[]>('guide_categories', []);
export const getSearchIndex = () => core<SearchIndex>('search_index', { version: 0, synonyms: [], docs: [] });
