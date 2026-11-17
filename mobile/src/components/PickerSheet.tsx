import { useMemo, useState } from 'react';
import { Modal, Pressable, ScrollView, TextInput, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

import { localeStore, useT } from '@/i18n';
import { fonts } from '@/theme/tokens';
import { Themed, useTheme } from '@/theme/theme';

import { Icon } from './Icon';
import { Text } from './ui';

export type PickerOption = { value: string; label: string };

/**
 * A field that opens a bottom sheet to choose from a list — the app's version
 * of the web's noor-picker (city, month, year). The sheet is wrapped in
 * <Themed> so its colours work in light and dark mode.
 */
export function PickerField({
  label,
  value,
  options,
  onChange,
  placeholder,
  searchable,
  icon,
}: {
  label: string;
  value: string | null;
  options: PickerOption[];
  onChange: (value: string) => void;
  placeholder: string;
  searchable?: boolean;
  icon?: string;
}) {
  const { c } = useTheme();
  const [open, setOpen] = useState(false);
  const selected = options.find((o) => o.value === value);

  return (
    <View className="gap-1.5">
      {label ? <Text weight="bold" className="text-sm text-np-text-muted">{label}</Text> : null}
      <Pressable
        onPress={() => setOpen(true)}
        accessibilityRole="button"
        accessibilityLabel={`${label || placeholder}: ${selected?.label ?? placeholder}`}
        className="min-h-[52px] flex-row items-center gap-2.5 rounded-2xl border border-np-border bg-np-surface px-4"
      >
        {icon ? <Icon name={icon} size={18} color={c.textMuted} /> : null}
        <Text className={`flex-1 text-base ${selected ? 'text-np-text' : 'text-np-text-faint'}`} numberOfLines={1}>
          {selected?.label ?? placeholder}
        </Text>
        <Icon name="chevron-down" size={18} color={c.textFaint} />
      </Pressable>
      <PickerSheet
        visible={open}
        title={label || placeholder}
        options={options}
        value={value}
        searchable={searchable}
        onClose={() => setOpen(false)}
        onPick={(v) => {
          onChange(v);
          setOpen(false);
        }}
      />
    </View>
  );
}

export function PickerSheet({
  visible,
  title,
  options,
  value,
  searchable,
  onClose,
  onPick,
}: {
  visible: boolean;
  title: string;
  options: PickerOption[];
  value: string | null;
  searchable?: boolean;
  onClose: () => void;
  onPick: (value: string) => void;
}) {
  const t = useT();
  const { c } = useTheme();
  const insets = useSafeAreaInsets();
  const [query, setQuery] = useState('');
  const shown = useMemo(() => {
    const q = query.trim().toLocaleLowerCase();
    return q ? options.filter((o) => o.label.toLocaleLowerCase().includes(q) || o.value === 'other') : options;
  }, [options, query]);

  return (
    <Modal visible={visible} animationType="slide" transparent onRequestClose={onClose} statusBarTranslucent>
      <Themed style={{ flex: 1 }}>
        <Pressable className="flex-1 bg-black/45" onPress={onClose} accessibilityLabel={t('Close')} />
        <View className="max-h-[75%] gap-3 rounded-t-[24px] bg-np-surface px-5 pt-3" style={{ paddingBottom: insets.bottom + 12 }}>
          <View className="h-1.5 w-10 self-center rounded-full bg-np-border-strong" />
          <View className="flex-row items-center justify-between">
            <Text weight="extra" className="text-lg" accessibilityRole="header">{title}</Text>
            <Pressable onPress={onClose} accessibilityRole="button" accessibilityLabel={t('Close')} className="h-9 w-9 items-center justify-center rounded-xl bg-np-surface-2">
              <Icon name="x" size={18} color={c.text} />
            </Pressable>
          </View>
          {searchable ? (
            <View className="h-12 flex-row items-center gap-2 rounded-2xl bg-np-surface-2 px-3">
              <Icon name="search" size={18} color={c.textMuted} />
              <TextInput
                value={query}
                onChangeText={setQuery}
                placeholder={t('Search…')}
                placeholderTextColor={c.textFaint}
                className="flex-1 text-base text-np-text"
                style={{ fontFamily: localeStore.get() === 'am' ? fonts.ethiopic : fonts.body }}
                accessibilityLabel={t('Search…')}
              />
            </View>
          ) : null}
          <ScrollView keyboardShouldPersistTaps="handled">
            {shown.map((option) => {
              const active = option.value === value;
              return (
                <Pressable
                  key={option.value}
                  onPress={() => onPick(option.value)}
                  accessibilityRole="radio"
                  accessibilityState={{ selected: active }}
                  className={`min-h-[50px] flex-row items-center rounded-xl px-3 ${active ? 'bg-np-primary-soft' : ''}`}
                >
                  <Text weight={active || option.value === 'other' ? 'bold' : 'regular'} className={`flex-1 text-base ${option.value === 'other' ? 'text-np-primary-text' : 'text-np-text'}`}>
                    {option.label}
                  </Text>
                  {active ? <Icon name="check" size={20} color={c.primaryText} /> : null}
                </Pressable>
              );
            })}
            {!shown.length ? <Text className="py-5 text-center text-np-text-muted">{t('Nothing found.')}</Text> : null}
          </ScrollView>
        </View>
      </Themed>
    </Modal>
  );
}
