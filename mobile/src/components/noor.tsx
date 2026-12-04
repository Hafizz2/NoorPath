import { useState, type ReactNode } from 'react';
import { Pressable, View, type PressableProps, type StyleProp, type ViewStyle } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import Svg, { Circle } from 'react-native-svg';

import { useTheme } from '@/theme/theme';

import { Icon } from './Icon';
import { Text } from './ui';

/**
 * The web app's building blocks (resources/views/assets/app-css.blade.php),
 * one component per class, so every screen looks like its web page:
 * .noor-hero-panel, .noor-hero-btn, .noor-hero-chip, .noor-card,
 * .noor-eyebrow, .noor-pill-link, conic progress rings.
 */

/** Space the screens leave at the bottom for the floating nav bar (74 px + 16 px + a bit). */
export const NAV_SPACE = 120;

/** How far the first card after a hero panel climbs onto it (.noor-hero-panel margin -74 + gap 18). */
export const HERO_OVERLAP = 56;

/** Card shadow (--np-shadow); none in dark mode, like the web. */
export function useCardShadow(): ViewStyle {
  const { isDark } = useTheme();
  return isDark ? {} : { shadowColor: '#0B2526', shadowOpacity: 0.07, shadowRadius: 9, shadowOffset: { width: 0, height: 6 }, elevation: 2 };
}

/**
 * The navy panel that starts every main screen. "overlap": the next card
 * climbs onto it (give that card marginTop: -HERO_OVERLAP); "flat": nothing
 * overlaps; "joined": continues into a navy cover block below.
 */
export function HeroPanel({
  children,
  variant = 'overlap',
  style,
  bleed = 20,
}: {
  children: ReactNode;
  variant?: 'overlap' | 'flat' | 'joined';
  style?: StyleProp<ViewStyle>;
  /** Horizontal padding (20 on most screens, 22 on reading pages). */
  bleed?: number;
}) {
  const insets = useSafeAreaInsets();
  return (
    <View
      className="bg-np-hero"
      style={[
        {
          paddingTop: insets.top + 20,
          paddingHorizontal: bleed,
          paddingBottom: variant === 'overlap' ? 76 : variant === 'flat' ? 24 : 0,
          borderBottomLeftRadius: variant === 'joined' ? 0 : 28,
          borderBottomRightRadius: variant === 'joined' ? 0 : 28,
          gap: 18,
        },
        style,
      ]}
    >
      {children}
    </View>
  );
}

/** Round-cornered icon button on the teal panel (back, search, close). */
export function HeroButton({ icon, onPress, label, size = 44, iconSize = 22, color }: { icon: string; onPress?: () => void; label: string; size?: number; iconSize?: number; color?: string }) {
  const { c } = useTheme();
  return (
    <Pressable
      onPress={onPress}
      accessibilityRole="button"
      accessibilityLabel={label}
      hitSlop={6}
      style={{ width: size, height: size, borderRadius: 12, backgroundColor: 'rgba(255,255,255,0.08)', alignItems: 'center', justifyContent: 'center' }}
    >
      <Icon name={icon} size={iconSize} color={color ?? c.onHero} />
    </Pressable>
  );
}

/** Pill on the teal panel (the streak flame). */
export function HeroChip({ icon, children }: { icon: string; children: ReactNode }) {
  const { c } = useTheme();
  return (
    <View style={{ height: 36, paddingHorizontal: 12, borderRadius: 999, backgroundColor: 'rgba(255,255,255,0.08)', flexDirection: 'row', alignItems: 'center', gap: 6 }}>
      <Icon name={icon} size={16} color={c.heroAccent} />
      <Text weight="bold" className="text-[14px] text-np-on-hero">{children}</Text>
    </View>
  );
}

/** Small uppercase label above a title (gold on the teal panel). */
export function Eyebrow({ children, onHero, size = 13, className }: { children: ReactNode; onHero?: boolean; size?: number; className?: string }) {
  return (
    <Text weight="extra" numberOfLines={1} className={`uppercase tracking-[1px] ${onHero ? 'text-np-hero-accent' : 'text-np-primary-text'} ${className ?? ''}`} style={{ fontSize: size }}>
      {children}
    </Text>
  );
}

/** Serif heading (.noor-display). */
export function Display({ children, size = 20, className, numberOfLines, style }: { children: ReactNode; size?: number; className?: string; numberOfLines?: number; style?: object }) {
  return (
    <Text weight="display" numberOfLines={numberOfLines} className={className} style={[{ fontSize: size, lineHeight: Math.round(size * 1.22) }, style]}>
      {children}
    </Text>
  );
}

/** White card with a hairline border and soft shadow (.noor-card). */
export function NoorCard({ children, onPress, style, className, radius = 16 }: { children: ReactNode; onPress?: () => void; style?: StyleProp<ViewStyle>; className?: string; radius?: number }) {
  const shadow = useCardShadow();
  const body = (
    <View className={`border border-np-border bg-np-surface ${className ?? ''}`} style={[{ borderRadius: radius }, shadow, style]}>
      {children}
    </View>
  );
  return onPress ? (
    <Press onPress={onPress} accessibilityRole="button" pressedStyle={{ opacity: 0.85 }}>
      {body}
    </Press>
  ) : (
    body
  );
}

/** Gold "See all ›" pill (.noor-pill-link). */
export function PillLink({ label, onPress, icon }: { label: string; onPress?: () => void; icon?: string }) {
  const { c } = useTheme();
  return (
    <Pressable onPress={onPress} accessibilityRole="link" className="h-[34px] flex-row items-center gap-1 self-start rounded-full bg-np-accent-soft px-3">
      {icon ? <Icon name={icon} size={14} color={c.accentText} /> : null}
      <Text weight="bold" className="text-[14px] text-np-accent-text">{label}</Text>
      {!icon ? <Icon name="chevron-right" size={14} color={c.accentText} /> : null}
    </Pressable>
  );
}

/** The web's conic-gradient ring: progress 0..1 around whatever is inside. */
export function Ring({ size, stroke, value, color, track, inner, children }: { size: number; stroke: number; value: number; color: string; track: string; inner?: string; children?: ReactNode }) {
  const r = (size - stroke) / 2;
  const circumference = 2 * Math.PI * r;
  const v = Math.max(0, Math.min(1, value));
  return (
    <View style={{ width: size, height: size, alignItems: 'center', justifyContent: 'center' }}>
      <Svg width={size} height={size} style={{ position: 'absolute', transform: [{ rotate: '-90deg' }] }}>
        {inner ? <Circle cx={size / 2} cy={size / 2} r={r - stroke / 2} fill={inner} /> : null}
        <Circle cx={size / 2} cy={size / 2} r={r} stroke={track} strokeWidth={stroke} fill="none" />
        {v > 0 ? (
          <Circle cx={size / 2} cy={size / 2} r={r} stroke={color} strokeWidth={stroke} fill="none" strokeDasharray={`${circumference * v} ${circumference}`} strokeLinecap="butt" />
        ) : null}
      </Svg>
      {children}
    </View>
  );
}

/** Thin progress bar (.noor-progress-track / .noor-progress-fill). */
export function Track({ value, height = 8, onHero }: { value: number; height?: number; onHero?: boolean }) {
  const { c } = useTheme();
  return (
    <View style={{ height, borderRadius: 999, overflow: 'hidden', backgroundColor: onHero ? 'rgba(255,255,255,0.16)' : c.surface2 }}>
      <View style={{ height: '100%', width: `${Math.max(0, Math.min(1, value)) * 100}%`, borderRadius: 999, backgroundColor: onHero ? c.heroAccent : c.progress }} />
    </View>
  );
}

/** Square icon tile (.noor-icon-tile). */
export function Tile({ icon, size = 44, radius = 14, color, background }: { icon: string; size?: number; radius?: number; color?: string; background?: string }) {
  const { c } = useTheme();
  return (
    <View style={{ width: size, height: size, borderRadius: radius, backgroundColor: background ?? c.primarySoft, alignItems: 'center', justifyContent: 'center' }}>
      <Icon name={icon} size={Math.round(size * 0.48)} color={color ?? c.primaryText} />
    </View>
  );
}

/** Primary button (.noor-btn-primary): navy, 52 px, rounded 12. */
export function PrimaryButton({ title, icon, onPress, disabled, height = 52, style }: { title: string; icon?: string; onPress?: () => void; disabled?: boolean; height?: number; style?: StyleProp<ViewStyle> }) {
  const { c } = useTheme();
  return (
    <Press
      onPress={onPress}
      disabled={disabled}
      accessibilityRole="button"
      accessibilityState={{ disabled: !!disabled }}
      style={[
        { height, borderRadius: 12, backgroundColor: c.primary, opacity: disabled ? 0.5 : 1, flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 8, paddingHorizontal: 16 },
        style,
      ]}
      pressedStyle={{ backgroundColor: c.primaryPress, transform: [{ scale: 0.98 }] }}
    >
      {icon ? <Icon name={icon} size={18} color={c.onPrimary} /> : null}
      <Text weight="bold" style={{ fontSize: 16, color: c.onPrimary }}>{title}</Text>
    </Press>
  );
}

/**
 * A Pressable whose look changes while pressed. NativeWind drops a style
 * written as a function ({ pressed }) => …, so the pressed state is tracked
 * here and every style stays a plain value.
 */
export function Press({
  style,
  pressedStyle,
  onPressIn,
  onPressOut,
  children,
  ...props
}: Omit<PressableProps, 'style' | 'children'> & { style?: StyleProp<ViewStyle>; pressedStyle?: StyleProp<ViewStyle>; children?: ReactNode }) {
  const [pressed, setPressed] = useState(false);
  return (
    <Pressable
      {...props}
      onPressIn={(e) => {
        setPressed(true);
        onPressIn?.(e);
      }}
      onPressOut={(e) => {
        setPressed(false);
        onPressOut?.(e);
      }}
      style={[style, pressed ? pressedStyle : null]}
    >
      {children}
    </Pressable>
  );
}

/** Secondary button (.noor-btn-secondary): white with a border. */
export function SecondaryButton({ title, icon, onPress, height = 52, style }: { title: string; icon?: string; onPress?: () => void; height?: number; style?: StyleProp<ViewStyle> }) {
  const { c } = useTheme();
  return (
    <Press
      onPress={onPress}
      accessibilityRole="button"
      style={[{ height, borderRadius: 12, borderWidth: 1, borderColor: c.borderStrong, backgroundColor: c.surface, flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 10, paddingHorizontal: 16 }, style]}
      pressedStyle={{ transform: [{ scale: 0.98 }] }}
    >
      {icon ? <Icon name={icon} size={18} color={c.text} /> : null}
      <Text weight="bold" style={{ fontSize: 15, color: c.text }}>{title}</Text>
    </Press>
  );
}
