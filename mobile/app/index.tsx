import { Redirect } from 'expo-router';
import { useEffect, useState } from 'react';

import { sessionStore } from '@/auth/session';
import { isSetupDone } from '@/content/installer';

/** Where the app opens: welcome (signed out), setup (content not downloaded yet), or home. */
export default function Index() {
  const session = sessionStore.use();
  const [setupDone, setSetupDone] = useState<boolean | null>(null);

  useEffect(() => {
    isSetupDone().then(setSetupDone);
  }, [session]);

  if (session === 'loading' || setupDone === null) return null;
  if (session === 'signedOut') return <Redirect href="/welcome" />;
  if (session === 'expired') return <Redirect href={{ pathname: '/login', params: { expired: '1' } }} />;
  if (!setupDone) return <Redirect href="/setup" />;
  return <Redirect href="/(tabs)" />;
}
