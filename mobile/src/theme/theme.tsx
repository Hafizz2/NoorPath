import { vars } from 'nativewind';
import { createContext, useContext, useMemo, type ReactNode } from 'react';
import { useColorScheme, View } from 'react-native';

import { kvGet, kvSet } from '@/db/database';
import { createStore } from '@/lib/store';

import { cssVar, dark, light, rgbTriplet, type Tokens } from './tokens';

/** Light / dark / follow the phone — as in the web app's Profile. */
export type ThemeChoice = 'system' | 'light' | 'dark';
export const themeChoice = createStore<ThemeChoice>('system');

export async function loadTheme() {
  themeChoice.set(await kvGet<ThemeChoice>('theme', 'system'));
}
export async function setTheme(choice: ThemeChoice) {
  themeChoice.set(choice);
  await kvSet('theme', choice);
}

const toVars = (tokens: Tokens) => vars(Object.fromEntries(Object.entries(tokens).map(([name, hex]) => [cssVar(name), rgbTriplet(hex)])));
const lightVars = toVars(light);
const darkVars = toVars(dark);

const ThemeContext = createContext<{ c: Tokens; isDark: boolean }>({ c: light, isDark: false });

/** Sets the colour variables for everything inside, so Tailwind classes follow the theme. */
export function ThemeProvider({ children }: { children: ReactNode }) {
  const system = useColorScheme();
  const choice = themeChoice.use();
  const isDark = choice === 'dark' || (choice === 'system' && system === 'dark');
  const value = useMemo(() => ({ c: isDark ? dark : light, isDark }), [isDark]);

  return (
    <ThemeContext.Provider value={value}>
      <View style={[{ flex: 1, backgroundColor: value.c.bg }, isDark ? darkVars : lightVars]}>{children}</View>
    </ThemeContext.Provider>
  );
}

/**
 * Pop-ups (Modal) render outside the root view, so they don't inherit the colour
 * variables: wrap their content in this, or Tailwind colours there are empty.
 */
export function Themed({ children, style, className }: { children: ReactNode; style?: object; className?: string }) {
  const { isDark } = useTheme();
  return (
    <View className={className} style={[isDark ? darkVars : lightVars, style]}>
      {children}
    </View>
  );
}

/** The current colours, for places that need a value rather than a class (icons, status bar). */
export const useTheme = () => useContext(ThemeContext);
