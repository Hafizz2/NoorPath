import { useWindowDimensions } from 'react-native';

/** The app's column is at most this wide (centred on tablets, foldables and in landscape; app/_layout.tsx). */
export const APP_MAX_WIDTH = 640;

/** The window size as the app's screens see it: the width capped at the column's. */
export function useAppSize() {
  const { width, height } = useWindowDimensions();
  return { width: Math.min(width, APP_MAX_WIDTH), height };
}
