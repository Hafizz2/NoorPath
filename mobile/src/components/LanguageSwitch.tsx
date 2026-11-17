import { Pressable, View } from 'react-native';

import { updateContent } from '@/content/updates';
import { kvSet } from '@/db/database';
import { LOCALES, localeStore, type Locale } from '@/i18n';
import { reschedule } from '@/notifications/reminders';

import { Text } from './ui';

/** Language picker. Lessons in the new language download in the background when online. */
export async function changeLocale(locale: Locale) {
  localeStore.set(locale);
  await kvSet('locale', locale);
  reschedule().catch(() => undefined);
  updateContent(true);
}

export function LanguageSwitch({ onHero }: { onHero?: boolean }) {
  const current = localeStore.use();
  return (
    <View className={`flex-row gap-0.5 self-start rounded-full p-1 ${onHero ? 'bg-white/10' : 'bg-np-surface-2'}`} accessibilityRole="radiogroup">
      {(Object.keys(LOCALES) as Locale[]).map((code) => {
        const active = code === current;
        return (
          <Pressable
            key={code}
            onPress={() => changeLocale(code)}
            accessibilityRole="radio"
            accessibilityState={{ selected: active }}
            className={`h-8 justify-center rounded-full px-3 ${active ? (onHero ? 'bg-white' : 'bg-np-surface') : ''}`}
          >
            <Text weight="bold" className={`text-[13px] ${active ? (onHero ? 'text-[#13294B]' : 'text-np-text') : onHero ? 'text-white/80' : 'text-np-text-muted'}`}>
              {LOCALES[code]}
            </Text>
          </Pressable>
        );
      })}
    </View>
  );
}
