import { memo } from 'react';
import { SvgXml } from 'react-native-svg';

import { useTheme } from '@/theme/theme';

import iconSet from './icons.json';

/**
 * The web app's icons (App\Support\Icons, exported to icons.json), so both
 * apps look the same. <Icon name="flame" size={20} color={c.flame} />
 */
const set = iconSet as { icons: Record<string, string>; aliases: Record<string, string>; filled: string[] };

export type IconName = string;

/** `fill`: draw the shape filled (e.g. a liked heart) instead of as an outline. */
export const Icon = memo(function Icon({ name, size = 20, color, fill }: { name: IconName; size?: number; color?: string; fill?: boolean }) {
  const { c } = useTheme();
  const resolved = set.aliases[name] ?? name;
  const filled = fill || resolved === 'star-filled' || set.filled.includes(resolved);
  const body = set.icons[resolved === 'star-filled' ? 'star' : resolved] ?? set.icons.star;
  const stroke = color ?? c.text;
  const xml = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="${filled ? stroke : 'none'}" stroke="${filled ? 'none' : stroke}" stroke-width="${size <= 16 ? 2.2 : 1.9}" stroke-linecap="round" stroke-linejoin="round">${body}</svg>`;
  return <SvgXml xml={xml} width={size} height={size} />;
});
