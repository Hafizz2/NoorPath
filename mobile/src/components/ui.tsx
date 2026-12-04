import { router } from 'expo-router';
import { useState, type ReactNode } from 'react';
import {
  ActivityIndicator,
  Pressable,
  Text as RNText,
  TextInput,
  View,
  type PressableProps,
  type ScrollViewProps,
  type TextInputProps,
  type TextProps,
} from 'react-native';
import { KeyboardAwareScrollView } from 'react-native-keyboard-controller';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

import { localeStore, useT } from '@/i18n';
import { useNetwork } from '@/net/network';
import { fonts } from '@/theme/tokens';
import { useTheme } from '@/theme/theme';

import { Icon } from './Icon';

/**
 * Building blocks matching the web app's components (noor-card,
 * noor-btn-primary, noor-hero-panel…). Colours come from Tailwind classes
 * bound to the theme tokens (bg-np-surface, text-np-text-muted…).
 */

type Weight = 'regular' | 'bold' | 'extra' | 'display';

const ETHIOPIC = /[ሀ-᎟ⶀ-⷟꬀-꬯]/;
const ARABIC = /[؀-ۿݐ-ݿﭐ-﷿ﹰ-﻿]/;

/** The plain text inside a Text (strings and numbers, one level of nesting). */
function textOf(children: ReactNode): string {
  if (typeof children === 'string' || typeof children === 'number') return String(children);
  if (Array.isArray(children)) return children.map(textOf).join('');
  return '';
}

/**
 * The font for a piece of text, chosen by its script as the web's font
 * stacks do: Arabic → Amiri; Ge'ez (Amharic) → Noto Sans / Serif Ethiopic;
 * everything else (English, numbers) → Manrope / Newsreader. Text with no
 * plain string inside (e.g. only nested Text) follows the app language.
 */
export function fontFor(weight: Weight, content: string, locale: string): string {
  if (ARABIC.test(content)) return fonts.arabic;
  const ethiopic = content ? ETHIOPIC.test(content) : locale === 'am';
  if (weight === 'display') return ethiopic ? fonts.displayEthiopic : fonts.display;
  if (ethiopic) return weight === 'regular' ? fonts.ethiopic : fonts.ethiopicBold;
  return weight === 'regular' ? fonts.body : weight === 'bold' ? fonts.bodyBold : fonts.bodyExtra;
}

/** Text in the web app's fonts (see fontFor). */
export function Text({ weight = 'regular', style, className, children, ...props }: TextProps & { weight?: Weight; className?: string }) {
  const locale = localeStore.use();
  const fontFamily = fontFor(weight, textOf(children), locale);
  // The theme's text colour only when the caller didn't choose one: two colour classes on one
  // element don't reliably let the later one win (white-on-white in dark mode).
  const hasColour = /(^|\s)text-(np-|white|black|transparent|\[#)/.test(className ?? '');
  return (
    <RNText {...props} className={`${hasColour ? '' : 'text-np-text '}${className ?? ''}`} style={[{ fontFamily }, style]}>
      {children}
    </RNText>
  );
}

export function Screen({
  children,
  scroll = true,
  padded = true,
  className,
  ...props
}: { children: ReactNode; scroll?: boolean; padded?: boolean; className?: string } & ScrollViewProps) {
  const insets = useSafeAreaInsets();
  if (!scroll) {
    return <View className={`flex-1 bg-np-bg ${padded ? 'px-5' : ''} ${className ?? ''}`} style={{ paddingTop: insets.top }}>{children}</View>;
  }
  return (
    // Scrolls the text box being typed in to just above the keyboard.
    <KeyboardAwareScrollView
      bottomOffset={24}
      className="flex-1 bg-np-bg"
      contentContainerStyle={{ paddingTop: insets.top + 8, paddingBottom: insets.bottom + 32 }}
      keyboardShouldPersistTaps="handled"
      {...props}
    >
      <View className={`${padded ? 'px-5' : ''} gap-4 ${className ?? ''}`}>{children}</View>
    </KeyboardAwareScrollView>
  );
}

export function Card({ children, className, onPress }: { children: ReactNode; className?: string; onPress?: () => void }) {
  const body = <View className={`rounded-card border border-np-border bg-np-surface p-4 ${className ?? ''}`}>{children}</View>;
  return onPress ? (
    <Pressable onPress={onPress} android_ripple={{ color: 'rgba(0,0,0,0.05)' }} accessibilityRole="button">
      {body}
    </Pressable>
  ) : (
    body
  );
}

export function Button({
  title,
  onPress,
  variant = 'primary',
  icon,
  loading,
  disabled,
  className,
  ...props
}: { title: string; variant?: 'primary' | 'secondary' | 'danger' | 'ghost' | 'onHero' | 'accent'; icon?: string; loading?: boolean; className?: string } & PressableProps) {
  const { c } = useTheme();
  const styles = {
    primary: { box: 'bg-np-primary', text: 'text-np-on-primary', color: c.onPrimary },
    secondary: { box: 'bg-np-surface border border-np-border-strong', text: 'text-np-text', color: c.text },
    danger: { box: 'bg-np-danger-soft', text: 'text-np-danger', color: c.danger },
    ghost: { box: 'bg-transparent', text: 'text-np-primary-text', color: c.primaryText },
    // On the teal panels (welcome, setup, results): white, outlined.
    // Gold, for the main action on the teal panels.
    accent: { box: 'bg-np-hero-accent', text: 'text-[#061B1C]', color: '#061B1C' },
    onHero: { box: 'bg-transparent border border-white/30', text: 'text-white', color: '#FFFFFF' },
  }[variant];
  const off = disabled || loading;
  return (
    <Pressable
      accessibilityRole="button"
      accessibilityState={{ disabled: !!off, busy: !!loading }}
      onPress={onPress}
      disabled={off}
      className={`min-h-[54px] flex-row items-center justify-center gap-2 rounded-2xl px-5 ${styles.box} ${off ? 'opacity-50' : ''} ${className ?? ''}`}
      {...props}
    >
      {loading ? <ActivityIndicator color={styles.color} /> : icon ? <Icon name={icon} size={20} color={styles.color} /> : null}
      <Text weight="extra" className={`text-base ${styles.text}`}>
        {title}
      </Text>
    </Pressable>
  );
}

export function ProgressBar({ value, className, tall }: { value: number; className?: string; tall?: boolean }) {
  const pct = Math.max(0, Math.min(1, value)) * 100;
  return (
    <View
      className={`${tall ? 'h-3' : 'h-2'} overflow-hidden rounded-full bg-np-surface-2 ${className ?? ''}`}
      accessibilityRole="progressbar"
      accessibilityValue={{ min: 0, max: 100, now: Math.round(pct) }}
    >
      <View className="h-full rounded-full bg-np-progress" style={{ width: `${pct}%` }} />
    </View>
  );
}

/** The navy panel at the top of the web app's screens. */
export function Hero({ eyebrow, title, subtitle, back, right, children }: { eyebrow?: string; title: string; subtitle?: string | null; back?: boolean; right?: ReactNode; children?: ReactNode }) {
  const { c } = useTheme();
  const insets = useSafeAreaInsets();
  const t = useT();
  return (
    <View className="gap-3 rounded-b-[28px] bg-np-hero px-5 pb-6" style={{ paddingTop: insets.top + 12 }}>
      {(back || right) && (
        <View className="flex-row items-center justify-between">
          {back ? (
            <Pressable
              onPress={() => (router.canGoBack() ? router.back() : router.replace('/'))}
              accessibilityRole="button"
              accessibilityLabel={t('Back')}
              className="h-11 w-11 items-center justify-center rounded-full bg-white/10"
            >
              <Icon name="chevron-left" size={22} color={c.onHero} />
            </Pressable>
          ) : (
            <View />
          )}
          {right}
        </View>
      )}
      {eyebrow ? (
        <Text weight="extra" className="text-[13px] uppercase tracking-wider text-np-hero-accent">
          {eyebrow}
        </Text>
      ) : null}
      <Text weight="extra" className="text-[28px] leading-[34px] text-np-on-hero" accessibilityRole="header">
        {title}
      </Text>
      {subtitle ? <Text className="text-[15px] leading-[22px] text-white/70">{subtitle}</Text> : null}
      {children}
    </View>
  );
}

export function IconTile({ name, size = 44, tone = 'primary' }: { name: string; size?: number; tone?: 'primary' | 'accent' | 'success' | 'danger' }) {
  const { c } = useTheme();
  const map = { primary: [c.primarySoft, c.primary], accent: [c.accentSoft, c.accentText], success: [c.successSoft, c.success], danger: [c.dangerSoft, c.danger] }[tone];
  return (
    <View style={{ width: size, height: size, borderRadius: size * 0.3, backgroundColor: map[0], alignItems: 'center', justifyContent: 'center' }}>
      <Icon name={name} size={size * 0.5} color={map[1]} />
    </View>
  );
}

/** A labelled text box, with an optional icon. With secureTextEntry it gets an eye button to show or hide the password. */
export function Field({ label, error, style, secureTextEntry, icon, ...props }: { label: string; error?: string | null; icon?: string } & TextInputProps) {
  const { c } = useTheme();
  const t = useT();
  const [visible, setVisible] = useState(false);
  return (
    <View className="gap-1.5">
      {label ? (
        <Text weight="bold" className="text-sm text-np-text-muted">
          {label}
        </Text>
      ) : null}
      <View className="justify-center">
        {icon ? (
          <View pointerEvents="none" className="absolute left-4 z-10">
            <Icon name={icon} size={18} color={c.textMuted} />
          </View>
        ) : null}
        <TextInput
          placeholderTextColor={c.textFaint}
          className={`min-h-[52px] rounded-2xl border bg-np-surface px-4 text-base text-np-text ${error ? 'border-np-danger' : 'border-np-border'} ${secureTextEntry ? 'pr-14' : ''} ${icon ? 'pl-11' : ''}`}
          accessibilityLabel={label || undefined}
          secureTextEntry={secureTextEntry && !visible}
          {...props}
          style={[{ fontFamily: localeStore.get() === 'am' ? fonts.ethiopic : fonts.body }, style]}
        />
        {secureTextEntry ? (
          <Pressable
            onPress={() => setVisible((v) => !v)}
            accessibilityRole="button"
            accessibilityLabel={t('Show or hide password')}
            hitSlop={8}
            className="absolute right-1.5 h-11 w-11 items-center justify-center rounded-xl"
          >
            <Icon name={visible ? 'eye-off' : 'eye'} size={20} color={c.textMuted} />
          </Pressable>
        ) : null}
      </View>
      {error ? <Text className="text-sm text-np-danger">{error}</Text> : null}
    </View>
  );
}

export function Segmented<T extends string>({ value, options, onChange }: { value: T; options: { value: T; label: string }[]; onChange: (v: T) => void }) {
  return (
    <View className="flex-row gap-1 rounded-2xl bg-np-surface-2 p-1">
      {options.map((option) => (
        <Pressable
          key={option.value}
          onPress={() => onChange(option.value)}
          accessibilityRole="radio"
          accessibilityState={{ selected: value === option.value }}
          className={`min-h-[42px] flex-1 items-center justify-center rounded-xl ${value === option.value ? 'bg-np-surface' : ''}`}
        >
          <Text weight={value === option.value ? 'extra' : 'bold'} className={`text-sm ${value === option.value ? 'text-np-text' : 'text-np-text-muted'}`}>
            {option.label}
          </Text>
        </Pressable>
      ))}
    </View>
  );
}

export function Empty({ icon, title, text, action }: { icon: string; title: string; text?: string; action?: ReactNode }) {
  return (
    <View className="items-center gap-3 px-6 py-10">
      <IconTile name={icon} size={56} />
      <Text weight="extra" className="text-center text-lg">
        {title}
      </Text>
      {text ? <Text className="text-center text-[15px] leading-[22px] text-np-text-muted">{text}</Text> : null}
      {action}
    </View>
  );
}

export function OfflineNote({ text }: { text?: string }) {
  const t = useT();
  const { c } = useTheme();
  const { online } = useNetwork();
  if (online) return null;
  return (
    <View className="flex-row items-center gap-2 rounded-2xl bg-np-surface-2 px-4 py-3">
      <Icon name="wifi-off" size={18} color={c.textMuted} />
      <Text className="flex-1 text-sm text-np-text-muted">{text ?? t('You are offline. Connect to the internet and try again.')}</Text>
    </View>
  );
}

export function SectionTitle({ children, action }: { children: string; action?: ReactNode }) {
  return (
    <View className="mt-2 flex-row items-center justify-between">
      <Text weight="extra" className="text-lg" accessibilityRole="header">
        {children}
      </Text>
      {action}
    </View>
  );
}

export function Row({ icon, title, subtitle, onPress, right }: { icon?: string; title: string; subtitle?: string | null; onPress?: () => void; right?: ReactNode }) {
  const { c } = useTheme();
  return (
    <Pressable onPress={onPress} disabled={!onPress} accessibilityRole={onPress ? 'button' : undefined} className="min-h-[56px] flex-row items-center gap-3 py-2">
      {icon ? <IconTile name={icon} size={40} /> : null}
      <View className="flex-1 gap-0.5">
        <Text weight="bold" className="text-[15px]">
          {title}
        </Text>
        {subtitle ? <Text className="text-[13px] text-np-text-muted">{subtitle}</Text> : null}
      </View>
      {right ?? (onPress ? <Icon name="chevron-right" size={18} color={c.textFaint} /> : null)}
    </Pressable>
  );
}

/** Bytes as "12.4 MB" / "340 KB" (as the web app shows file sizes). */
export const fileSize = (bytes: number) => (bytes >= 1048576 ? (bytes / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(bytes / 1024)) + ' KB');
