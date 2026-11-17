import { getChecklistItems, getLessonIndex, getPaths } from '@/content/repo';
import type { ChecklistItem } from '@/content/types';

import { today } from './day';
import { getHabits, getLogs, getProgress } from './local';

/** The lesson to continue with: the first one not finished, in journey order (as Lesson::nextFor). */
export async function nextLesson() {
  const [index, progress] = await Promise.all([getLessonIndex(), getProgress()]);
  const next = index.find((lesson) => !progress.get(lesson.id)?.completed_at) ?? null;
  if (!next) return null;
  const inPath = index.filter((l) => l.pathId === next.pathId);
  const position = inPath.findIndex((l) => l.id === next.id) + 1;
  const path = (await getPaths()).find((p) => p.id === next.pathId);
  return {
    ...next,
    pathTitle: path?.title ?? '',
    position,
    total: inPath.length,
    started: [...progress.values()].some((p) => p.completed_at),
  };
}

export async function pathsWithProgress() {
  const [paths, progress] = await Promise.all([getPaths(), getProgress()]);
  return paths.map((path) => {
    const lessons = path.levels.flatMap((level) => level.lessons);
    const done = lessons.filter((lesson) => progress.get(lesson.id)?.completed_at).length;
    return { path, done, total: lessons.length };
  });
}

export type Task = ChecklistItem & { client_id?: string | null; done: boolean };

/** The day's tasks (shared ones, then the learner's own habits) with whether each is ticked. */
export async function tasksFor(day: string = today()): Promise<Task[]> {
  const [items, habits, logs] = await Promise.all([getChecklistItems(), getHabits(), getLogs(day)]);
  const doneIds = new Set(logs.filter((log) => log.date === day).map((log) => log.item_id));
  return [...items, ...habits].map((item) => ({ ...item, done: doneIds.has(item.id) }));
}
