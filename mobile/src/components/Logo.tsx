import { Image } from 'react-native';

import { useTheme } from '@/theme/theme';

/**
 * The whole Rihla logo (R tile + رحلة · ሪሕላ · RIHLA), made by `php artisan
 * rihla:brand`. Teal words on light screens; ivory in dark mode or on a teal
 * panel (onHero). `height` in dp; the width follows.
 */
const RATIO = 776 / 240;

export function Logo({ height = 48, onHero, style }: { height?: number; onHero?: boolean; style?: object }) {
  const { isDark } = useTheme();
  const light = onHero || isDark;
  return (
    <Image
      source={light ? require('../../assets/lockup-light.png') : require('../../assets/lockup.png')}
      style={[{ width: height * RATIO, height }, style]}
      resizeMode="contain"
      accessibilityRole="image"
      accessibilityLabel="Rihla — رحلة · ሪሕላ"
    />
  );
}
