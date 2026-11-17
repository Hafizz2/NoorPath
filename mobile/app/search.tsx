import { router, useLocalSearchParams } from 'expo-router';
import { useMemo, useState } from 'react';
import { Pressable, TextInput, View } from 'react-native';

import { Icon } from '@/components/Icon';
import { Card, Empty, Screen, Text } from '@/components/ui';
import { getSearchIndex } from '@/content/repo';
import { search } from '@/content/search';
import { localeStore, useT } from '@/i18n';
import { useData } from '@/lib/useData';
import { fonts } from '@/theme/tokens';
import { useTheme } from '@/theme/theme';

/** Search lessons, guides and daily tasks — on the phone, no internet needed. */
export default function SearchScreen() {
  const t = useT();
  const { c } = useTheme();
  const index = useData(getSearchIndex);
  const params = useLocalSearchParams<{ q?: string }>();
  const [query, setQuery] = useState(params.q ?? '');
  const results = useMemo(() => (index && query.trim().length >= 2 ? search(index, query) : []), [index, query]);

  const open = (url: string) => {
    const [, kind, key] = url.split('/');
    if (kind === 'lessons') router.push(`/lesson/${key}`);
    else if (kind === 'guides') router.push(`/guide/${key}`);
    else router.push('/(tabs)/daily');
  };

  return (
    <Screen>
      <View className="flex-row items-center gap-2">
        <Pressable onPress={() => router.back()} accessibilityRole="button" accessibilityLabel={t('Back')} className="h-11 w-11 items-center justify-center rounded-full bg-np-surface-2">
          <Icon name="chevron-left" size={22} color={c.text} />
        </Pressable>
        <View className="h-12 flex-1 flex-row items-center gap-2 rounded-2xl border border-np-border bg-np-surface px-3">
          <Icon name="search" size={18} color={c.textFaint} />
          <TextInput
            value={query}
            onChangeText={setQuery}
            autoFocus
            placeholder={t('Search lessons and guides')}
            placeholderTextColor={c.textFaint}
            className="flex-1 text-base text-np-text"
            style={{ fontFamily: localeStore.get() === 'am' ? fonts.ethiopic : fonts.body }}
            returnKeyType="search"
            accessibilityLabel={t('Search')}
          />
        </View>
      </View>

      {query.trim().length >= 2 && !results.length ? <Empty icon="search" title={t('Nothing found')} text={t('Try another word, or a shorter one.')} /> : null}

      {results.map(({ doc, snippet }) => (
        <Card key={`${doc.k}${doc.id}`} onPress={() => open(doc.url)} className="gap-1">
          <Text weight="extra" className="text-xs uppercase tracking-wider text-np-primary-text">
            {doc.k === 'lesson' ? t('Lesson') : doc.k === 'guide' ? t('Guide') : t('Daily task')}
          </Text>
          <Text weight="bold" className="text-base">{doc.title}</Text>
          {doc.sub ? <Text className="text-xs text-np-text-muted">{doc.sub}</Text> : null}
          {snippet ? <Text numberOfLines={3} className="text-[14px] leading-[21px] text-np-text-muted">{snippet}</Text> : null}
        </Card>
      ))}
    </Screen>
  );
}
