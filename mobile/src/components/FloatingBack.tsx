import { Pressable } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

import { useT } from '@/i18n';
import { useTheme } from '@/theme/theme';

import { Icon } from './Icon';

/**
 * The back button that stays pinned top-left while reading a long lesson,
 * guide or page (web: .noor-float-back). Screens leave a 44 px spacer in their
 * header where it sits at first.
 */
export function FloatingBack({ onPress, label }: { onPress: () => void; label?: string }) {
  const t = useT();
  const { c } = useTheme();
  const insets = useSafeAreaInsets();
  return (
    <Pressable
      onPress={onPress}
      accessibilityRole="button"
      accessibilityLabel={label ?? t('Back')}
      hitSlop={6}
      style={{
        position: 'absolute',
        top: insets.top + 20,
        left: 22,
        width: 44,
        height: 44,
        borderRadius: 12,
        backgroundColor: c.hero,
        borderWidth: 1,
        borderColor: 'rgba(255,255,255,0.14)',
        alignItems: 'center',
        justifyContent: 'center',
        shadowColor: '#000',
        shadowOpacity: 0.25,
        shadowRadius: 12,
        shadowOffset: { width: 0, height: 8 },
        elevation: 8,
      }}
    >
      <Icon name="chevron-left" size={22} color={c.onHero} />
    </Pressable>
  );
}
