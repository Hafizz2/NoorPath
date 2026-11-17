import { useEffect, useState } from 'react';

import { contentVersion } from '@/content/repo';
import { localeStore } from '@/i18n';

import { dataVersion } from './store';

/**
 * Loads something from the phone's database and loads it again whenever the
 * learner's data, the content or the language changes. undefined while loading.
 */
export function useData<T>(load: () => Promise<T>, deps: unknown[] = []): T | undefined {
  const data = dataVersion.use();
  const content = contentVersion.use();
  const locale = localeStore.use();
  const [value, setValue] = useState<T>();

  useEffect(() => {
    let alive = true;
    load()
      .then((v) => alive && setValue(v))
      .catch(() => undefined);
    return () => {
      alive = false;
    };
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [data, content, locale, ...deps]);

  return value;
}
