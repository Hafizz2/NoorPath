/**
 * Colours come from the web app's tokens (src/theme/tokens.ts) as CSS
 * variables, so `bg-np-surface` is white in light mode and navy-grey in dark
 * mode without dark: variants everywhere.
 */
const names = ['bg', 'surface', 'surface-2', 'border', 'border-strong', 'text', 'text-muted', 'text-faint', 'primary',
  'primary-press', 'on-primary', 'primary-soft', 'primary-text', 'accent', 'accent-soft', 'accent-text', 'on-accent',
  'hero', 'on-hero', 'hero-accent', 'progress', 'success', 'success-soft', 'flame', 'gem', 'danger', 'danger-soft', 'telegram'];

/** @type {import('tailwindcss').Config} */
module.exports = {
  content: ['./app/**/*.{ts,tsx}', './src/**/*.{ts,tsx}'],
  presets: [require('nativewind/preset')],
  theme: {
    extend: {
      colors: {
        np: Object.fromEntries(names.map((n) => [n, `rgb(var(--np-${n}) / <alpha-value>)`])),
      },
      fontFamily: {
        body: ['Manrope_400Regular'],
        bold: ['Manrope_700Bold'],
        extra: ['Manrope_800ExtraBold'],
        ethiopic: ['NotoSansEthiopic_400Regular'],
        'ethiopic-bold': ['NotoSansEthiopic_700Bold'],
      },
      borderRadius: { card: '16px', xl2: '20px' },
    },
  },
  plugins: [],
};
