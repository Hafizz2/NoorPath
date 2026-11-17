/**
 * One-at-a-time access to the learner's data on the phone. A tap (apply +
 * queue) and a sync (replace with the server's state + re-apply what is still
 * queued) must never interleave, or the sync can wipe a tap it hasn't seen.
 */
let tail: Promise<unknown> = Promise.resolve();

export function exclusive<T>(work: () => Promise<T>): Promise<T> {
  const run = tail.then(work, work);
  tail = run.catch(() => undefined);
  return run;
}
