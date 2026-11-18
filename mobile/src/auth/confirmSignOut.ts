import { router } from 'expo-router';
import { Alert } from 'react-native';

import { t } from '@/i18n';

import { signOut } from './session';

/** "Log out?" — warns first when there are changes the server hasn't had yet (they'd be lost). */
export function confirmSignOut(pending: number) {
  const go = async () => {
    await signOut();
    router.replace('/welcome');
  };
  Alert.alert(
    t('Log out?'),
    pending ? t('You have :count changes that are not sent yet. If you log out now, they will be lost. Connect to the internet first to keep them.', { count: pending }) : undefined,
    [
      { text: t('Cancel'), style: 'cancel' },
      { text: t('Log out'), style: 'destructive', onPress: go },
    ],
  );
}
