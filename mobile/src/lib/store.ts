import { useSyncExternalStore } from 'react';

export type Store<T> = {
  get: () => T;
  set: (next: T | ((current: T) => T)) => void;
  subscribe: (listener: () => void) => () => void;
  use: () => T;
};

/** A tiny observable value: get/set from anywhere, `use()` in components. */
export function createStore<T>(initial: T): Store<T> {
  let value = initial;
  const listeners = new Set<() => void>();

  const store: Store<T> = {
    get: () => value,
    set(next) {
      const resolved = typeof next === 'function' ? (next as (current: T) => T)(value) : next;
      if (Object.is(resolved, value)) return;
      value = resolved;
      listeners.forEach((listener) => listener());
    },
    subscribe(listener) {
      listeners.add(listener);
      return () => {
        listeners.delete(listener);
      };
    },
    // A hook: call it only inside components.
    use: () => useSyncExternalStore(store.subscribe, store.get, store.get),
  };
  return store;
}

/** Bumped whenever the learner's local data changes; screens re-read when it moves. */
export const dataVersion = createStore(0);
export const bumpData = () => dataVersion.set((v) => v + 1);
