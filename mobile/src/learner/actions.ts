import { exclusive } from '@/lib/lock';
import { syncSoon } from '@/sync/engine';
import { enqueue, makeEvent, type EventType } from '@/sync/queue';

import type { Answer } from './quiz';
import { applyLocal } from './local';

/**
 * What the learner does in the app. Each action is applied on the phone at
 * once (works offline), written to the sync queue, and sent to the server in
 * the background.
 */
async function act(type: EventType, payload: Record<string, any>) {
  const event = makeEvent(type, payload);
  await exclusive(async () => {
    await applyLocal(event);
    await enqueue(event);
  });
  syncSoon();
  return event;
}

export const completeLesson = (lessonId: number) => act('lesson.complete', { lesson_id: lessonId });

export const submitQuiz = (lessonId: number, answers: Record<number, Answer>) =>
  act('quiz.submit', { lesson_id: lessonId, answers: Object.entries(answers).map(([questionId, answer]) => ({ question_id: Number(questionId), answer })) });

/** A daily task or own habit, done or not done on a day. Own habits made offline are named by their client id. */
export const setTask = (item: { id: number; client_id?: string | null }, date: string, completed: boolean) =>
  act('checklist.set', item.id > 0 ? { item_id: item.id, date, completed } : { item_client_id: item.client_id, date, completed });

export const createHabit = (title: string) => act('checklist.create', { title: title.trim() });

/** Removes one of the learner's own habits (own habits made offline are named by their client id). */
export const deleteHabit = (item: { id: number; client_id?: string | null }) =>
  act('checklist.delete', item.id > 0 ? { item_id: item.id } : { item_client_id: item.client_id });

/** Read a lesson to the end: counts for today's streak (its quiz may come later). */
export const readLesson = (lessonId: number) => act('lesson.read', { lesson_id: lessonId });

/** "OK" on a pop-up message; the admin sees how many learners saw it. */
export const acknowledgePopup = (popupId: number) => act('popup.ack', { popup_id: popupId });

export const createPost = (post: { body: string; title?: string; tag?: string | null }) =>
  act('post.create', { body: post.body.trim(), title: post.title?.trim() || null, tag: post.tag ?? null });

export const createComment = (postId: number, body: string) => act('comment.create', { post_id: postId, body: body.trim() });

export const likePost = (postId: number, liked: boolean) => act('post.like', { post_id: postId, liked });

export type ReportReason = 'spam' | 'offensive' | 'harmful' | 'false_info' | 'other';
export const report = (type: 'post' | 'comment', id: number, reason: ReportReason, details?: string) =>
  act('report.create', { type, id, reason, details: details ?? null });

export const blockUser = (userId: number, blocked: boolean) => act('user.block', { user_id: userId, blocked });
