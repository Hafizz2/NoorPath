import { api } from '@/api/client';
import type { Post } from '@/content/types';
import { db } from '@/db/database';
import { getBlockedUserIds, getMyPosts } from '@/learner/local';
import { bumpData } from '@/lib/store';
import { isOnline } from '@/net/network';
import { listQueue } from '@/sync/queue';

/**
 * Community posts. The newest page is kept on the phone, so the community
 * can be read offline; new posts, replies, likes and reports go through the
 * sync queue like every other action.
 */
export async function cachedPosts(): Promise<Post[]> {
  const blocked = new Set(await getBlockedUserIds());
  const rows = await (await db()).getAllAsync<{ json: string }>('SELECT json FROM posts ORDER BY ord');
  return rows.map((row) => JSON.parse(row.json) as Post).filter((post) => !post.user || !blocked.has(post.user.id));
}

/** Fetches the newest posts and keeps them for offline reading. Returns false when offline. */
export async function refreshPosts(): Promise<boolean> {
  if (!isOnline()) return false;
  const answer = await api<{ data: Post[] }>('/community/posts');
  const database = await db();
  await database.withTransactionAsync(async () => {
    await database.runAsync('DELETE FROM posts WHERE detail = 0');
    let ord = 0;
    for (const post of answer.data) {
      await database.runAsync('INSERT OR REPLACE INTO posts (id, json, ord, detail) VALUES (?, ?, ?, 0)', post.id, JSON.stringify(post), ord++);
    }
  });
  bumpData();
  return true;
}

/** One post with its replies; the copy on the phone when offline. */
export async function loadPost(id: number): Promise<Post | null> {
  const database = await db();
  if (isOnline()) {
    try {
      const { data } = await api<{ data: Post }>(`/community/posts/${id}`);
      await database.runAsync(
        'INSERT INTO posts (id, json, ord, detail) VALUES (?, ?, 9999, 1) ON CONFLICT(id) DO UPDATE SET json = excluded.json',
        id,
        JSON.stringify(data),
      );
      return data;
    } catch {
      // fall through to the saved copy
    }
  }
  const row = await database.getFirstAsync<{ json: string }>('SELECT json FROM posts WHERE id = ?', id);
  return row ? (JSON.parse(row.json) as Post) : null;
}

/** The learner's own posts: waiting to be sent, and waiting for a moderator. */
export async function myWaitingPosts(): Promise<{ body: string; title: string | null; state: 'unsent' | 'pending' | 'rejected' }[]> {
  const unsent = (await listQueue())
    .filter((event) => event.type === 'post.create')
    .map((event) => ({ body: String(event.payload.body), title: event.payload.title ?? null, state: 'unsent' as const }));
  const pending = (await getMyPosts())
    .filter((post) => post.status !== 'approved')
    .map((post) => ({ body: post.body, title: post.title, state: post.status === 'rejected' ? ('rejected' as const) : ('pending' as const) }));
  return [...unsent, ...pending];
}

/** Replies written offline for a post, shown under it until they are sent. */
export async function unsentReplies(postId: number): Promise<string[]> {
  return (await listQueue()).filter((e) => e.type === 'comment.create' && e.payload.post_id === postId).map((e) => String(e.payload.body));
}
