/**
 * Rihla design tokens — the same values as the web app
 * (resources/views/assets/app-css.blade.php, --np-*): navy + gold, light and
 * dark. Tailwind classes (bg-np-bg, text-np-text-muted…) read them as CSS
 * variables set on the root view (ThemeProvider), so switching theme is just
 * a different set of values.
 */
export const light = {
  bg: '#F6F5F1',
  surface: '#FFFFFF',
  surface2: '#EFEDE6',
  border: '#E3DFD4',
  borderStrong: '#D2CDBF',
  text: '#0F1B2D',
  textMuted: '#556074',
  textFaint: '#8B93A1',
  primary: '#13294B',
  primaryPress: '#0D1E38',
  onPrimary: '#FFFFFF',
  primarySoft: '#E8EDF5',
  primaryText: '#8C6516',
  accent: '#C59A3F',
  accentSoft: '#F4EAD2',
  accentText: '#8C6516',
  onAccent: '#0B1220',
  hero: '#13294B',
  onHero: '#FFFFFF',
  heroAccent: '#D4A646',
  progress: '#13294B',
  success: '#2E7D5B',
  successSoft: '#E3F1EA',
  flame: '#C77A2C',
  gem: '#2B7FA0',
  danger: '#B3423A',
  dangerSoft: '#F8E5E3',
  heart: '#B3423A',
  telegram: '#229ED9',
} as const;

export type Tokens = { [K in keyof typeof light]: string };

export const dark: Tokens = {
  bg: '#0B1220',
  surface: '#121B2D',
  surface2: '#18233A',
  border: '#25324A',
  borderStrong: '#33415C',
  text: '#EDF0F5',
  textMuted: '#A2ACBD',
  textFaint: '#6E7A90',
  primary: '#D4A646',
  primaryPress: '#C2953A',
  onPrimary: '#0B1220',
  primarySoft: '#2A2A26',
  primaryText: '#DDB867',
  accent: '#D4A646',
  accentSoft: '#2C2A22',
  accentText: '#DDB867',
  onAccent: '#0B1220',
  hero: '#14244A',
  onHero: '#FFFFFF',
  heroAccent: '#D4A646',
  progress: '#D4A646',
  success: '#5CC496',
  successSoft: '#17302A',
  flame: '#E9A35A',
  gem: '#6CC5D9',
  danger: '#E8847A',
  dangerSoft: '#33201F',
  heart: '#E8847A',
  telegram: '#229ED9',
};

/** Token name → CSS variable name used by tailwind.config.js. */
export const cssVar = (name: string) => '--np-' + name.replace(/[A-Z0-9]/g, (c) => '-' + c.toLowerCase());

/** "#13294B" → "19 41 75", the form Tailwind's rgb(var(--x) / <alpha>) needs. */
export function rgbTriplet(hex: string): string {
  const h = hex.replace('#', '');
  return [0, 2, 4].map((i) => parseInt(h.slice(i, i + 2), 16)).join(' ');
}

export const fonts = {
  body: 'Manrope_400Regular',
  bodyBold: 'Manrope_700Bold',
  bodyExtra: 'Manrope_800ExtraBold',
  ethiopic: 'NotoSansEthiopic_400Regular',
  ethiopicBold: 'NotoSansEthiopic_700Bold',
  /** Headings (the web's .noor-display): Newsreader, and Noto Serif Ethiopic for Ge'ez script. */
  display: 'Newsreader_600SemiBold',
  displayEthiopic: 'NotoSerifEthiopic_600SemiBold',
  /** Arabic (Quran, du'a): Amiri, as on the web (.noor-arabic). */
  arabic: 'Amiri_400Regular',
} as const;
