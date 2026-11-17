import { useCallback } from 'react';

import { createStore } from '@/lib/store';

import am from './lang/am.json';
import en from './lang/en.json';

/**
 * UI text, shared with the website (lang/*.json, copied by scripts/sync-lang.mjs).
 * Keys are the English text: t('Log in') → "ግባ". Amharic is the default.
 * Placeholders work like Laravel's: t(':count steps', { count: 9 }).
 */
export const LOCALES = { am: 'አማርኛ', en: 'English' } as const;
export type Locale = keyof typeof LOCALES;

const tables: Record<Locale, Record<string, string>> = { am, en };

export const localeStore = createStore<Locale>('am');

export function t(key: string, replace: Record<string, string | number> = {}): string {
  let line = tables[localeStore.get()]?.[key] ?? key;
  for (const [name, value] of Object.entries(replace)) {
    line = line.split(':' + name).join(String(value));
  }
  return line;
}

/** t() that re-renders the component when the language changes. */
export function useT() {
  const locale = localeStore.use();
  return useCallback(
    (key: string, replace?: Record<string, string | number>) => t(key, replace),
    // eslint-disable-next-line react-hooks/exhaustive-deps
    [locale],
  );
}

export const isLocale = (value: unknown): value is Locale => typeof value === 'string' && value in LOCALES;
