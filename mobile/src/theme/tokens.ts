/**
 * Rihla design tokens — the same values as the web app
 * (resources/views/assets/app-css.blade.php, --np-*): teal + gold, light and
 * dark. Tailwind classes (bg-np-bg, text-np-text-muted…) read them as CSS
 * variables set on the root view (ThemeProvider), so switching theme is just
 * a different set of values.
 */
export const light = {
  bg: '#FAF8F5',
  surface: '#FFFFFF',
  surface2: '#F1EEE7',
  border: '#E6E1D6',
  borderStrong: '#D5CEBF',
  text: '#0B2526',
  textMuted: '#52666A',
  textFaint: '#8A9A9C',
  primary: '#093D3F',
  primaryPress: '#062E30',
  onPrimary: '#FFFFFF',
  primarySoft: '#E3EFEE',
  primaryText: '#8A6422',
  accent: '#D4A85E',
  accentSoft: '#F6ECD9',
  accentText: '#8A6422',
  onAccent: '#061B1C',
  hero: '#093D3F',
  onHero: '#FFFFFF',
  heroAccent: '#D4A85E',
  progress: '#093D3F',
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
  bg: '#061B1C',
  surface: '#0C2627',
  surface2: '#12302F',
  border: '#1C3B3B',
  borderStrong: '#29504F',
  text: '#EEF3F1',
  textMuted: '#A3B5B3',
  textFaint: '#6C8584',
  primary: '#D4A85E',
  primaryPress: '#C29550',
  onPrimary: '#061B1C',
  primarySoft: '#1E2F26',
  primaryText: '#E0BD7E',
  accent: '#D4A85E',
  accentSoft: '#22301F',
  accentText: '#E0BD7E',
  onAccent: '#061B1C',
  hero: '#0E4446',
  onHero: '#FFFFFF',
  heroAccent: '#D4A85E',
  progress: '#D4A85E',
  success: '#5CC496',
  successSoft: '#123A2E',
  flame: '#E9A35A',
  gem: '#6CC5D9',
  danger: '#E8847A',
  dangerSoft: '#3A2220',
  heart: '#E8847A',
  telegram: '#229ED9',
};

/** Token name → CSS variable name used by tailwind.config.js. */
export const cssVar = (name: string) => '--np-' + name.replace(/[A-Z0-9]/g, (c) => '-' + c.toLowerCase());

/** "#093D3F" → "19 41 75", the form Tailwind's rgb(var(--x) / <alpha>) needs. */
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
