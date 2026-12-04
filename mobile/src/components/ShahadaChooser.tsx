import { useMemo, useState } from 'react';
import { Pressable, View } from 'react-native';

import { localeStore, useT } from '@/i18n';

import { PickerField } from './PickerSheet';
import { Text } from './ui';

/**
 * "When did you take your shahada?" — the same chooser as the web sign-up:
 * a quick answer (most reverts don't remember the exact day), or month and
 * year, or "Muslim since birth". Gives back a Y-m-d date (approximate is fine;
 * it can be changed later), or BORN_MUSLIM.
 */
type Mode = 'recent' | 'months' | 'year' | 'years' | 'exact' | 'birth';

/** The chooser's answer for "Muslim since birth" (no shahada date). */
export const BORN_MUSLIM = 'birth';

/** What to send to the server for the chooser's answer. */
export const shahadaFields = (answer: string) => (answer === BORN_MUSLIM ? { born_muslim: true } : { shahada_date: answer, born_muslim: false });

const iso = (d: Date) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
const ago = (months: number, days = 0) => {
  const d = new Date();
  d.setMonth(d.getMonth() - months);
  d.setDate(d.getDate() - days);
  return iso(d);
};

export function shahadaDate(mode: Mode | null, month: string, year: string): string | null {
  switch (mode) {
    case 'recent':
      return ago(0, 14);
    case 'months':
      return ago(3);
    case 'year':
      return ago(9);
    case 'years':
      return ago(24);
    case 'birth':
      return BORN_MUSLIM;
    case 'exact': {
      if (!month || !year) return null;
      const d = new Date(Number(year), Number(month) - 1, 15);
      return iso(d > new Date() ? new Date() : d);
    }
    default:
      return null;
  }
}

/**
 * `initial` (editing): the saved date shows as its month and year. Until they
 * change something, onChange isn't called, so the exact saved day is kept.
 */
export function ShahadaChooser({ onChange, initial, bornMuslim }: { onChange: (date: string | null) => void; initial?: string | null; bornMuslim?: boolean }) {
  const t = useT();
  const locale = localeStore.use();
  const [mode, setMode] = useState<Mode | null>(bornMuslim ? 'birth' : initial ? 'exact' : null);
  const [month, setMonth] = useState(initial ? String(Number(initial.slice(5, 7))) : '');
  const [year, setYear] = useState(initial ? initial.slice(0, 4) : '');

  const months = useMemo(() => {
    const format = new Intl.DateTimeFormat(locale === 'am' ? 'am-ET' : 'en-GB', { month: 'long', timeZone: 'UTC' });
    return Array.from({ length: 12 }, (_, i) => ({ value: String(i + 1), label: format.format(new Date(Date.UTC(2000, i, 15))) }));
  }, [locale]);
  const years = useMemo(() => {
    const now = new Date().getFullYear();
    return Array.from({ length: now - 1950 + 1 }, (_, i) => ({ value: String(now - i), label: String(now - i) }));
  }, []);

  const update = (next: { mode?: Mode; month?: string; year?: string }) => {
    const m = next.mode ?? mode;
    const mo = next.month ?? month;
    const y = next.year ?? year;
    if (next.mode) setMode(next.mode);
    if (next.month !== undefined) setMonth(next.month);
    if (next.year !== undefined) setYear(next.year);
    onChange(shahadaDate(m, mo, y));
  };

  const choices: [Mode, string][] = [
    ['recent', t('In the last month')],
    ['months', t('1–6 months ago')],
    ['year', t('6–12 months ago')],
    ['years', t('1–3 years ago')],
    ['exact', t('I know the month and year')],
    ['birth', t('Muslim since birth')],
  ];

  return (
    <View className="gap-2.5">
      <Text weight="bold" className="text-sm text-np-text-muted">{t('When did you take your shahada?')}</Text>
      <View className="flex-row flex-wrap gap-2" accessibilityRole="radiogroup">
        {choices.map(([key, label]) => {
          const active = mode === key;
          return (
            <Pressable
              key={key}
              onPress={() => update({ mode: key })}
              accessibilityRole="radio"
              accessibilityState={{ selected: active }}
              className={`min-h-[44px] justify-center rounded-xl border border-b-[3px] px-4 ${active ? 'border-np-primary bg-np-primary-soft' : 'border-np-border bg-np-surface'}`}
            >
              <Text weight="bold" className={`text-[15px] ${active ? 'text-np-primary-text' : 'text-np-text'}`}>{label}</Text>
            </Pressable>
          );
        })}
      </View>
      {mode === 'exact' ? (
        <View className="flex-row gap-2.5">
          <View className="flex-[1.3]">
            <PickerField label="" value={month || null} options={months} onChange={(v) => update({ month: v })} placeholder={t('Month')} />
          </View>
          <View className="flex-1">
            <PickerField label="" value={year || null} options={years} onChange={(v) => update({ year: v })} placeholder={t('Year')} />
          </View>
        </View>
      ) : null}
      {initial === undefined ? <Text className="text-[13px] text-np-text-muted">{t('An approximate answer is fine — you can change it later on your profile.')}</Text> : null}
    </View>
  );
}
