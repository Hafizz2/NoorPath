import * as WebBrowser from 'expo-web-browser';
import { router, useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { KeyboardAvoidingView, Platform, Pressable, View } from 'react-native';

import { ApiError, firstError, OfflineError } from '@/api/client';
import { signIn } from '@/auth/session';
import { Button, Field, Hero, OfflineNote, Screen, Text } from '@/components/ui';
import { LINKS } from '@/config';
import { useT } from '@/i18n';
import { useNetwork } from '@/net/network';

export default function Login() {
  const t = useT();
  const { expired } = useLocalSearchParams<{ expired?: string }>();
  const { online } = useNetwork();
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [error, setError] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);

  const submit = async () => {
    setError(null);
    setBusy(true);
    try {
      await signIn(email, password);
      router.replace('/');
    } catch (e) {
      setError(
        e instanceof OfflineError
          ? t('You need internet to sign in. Connect and try again — after that, Rihla works offline.')
          : e instanceof ApiError && e.status === 401
            ? t('These credentials do not match our records.')
            : firstError(e),
      );
    } finally {
      setBusy(false);
    }
  };

  return (
    <KeyboardAvoidingView className="flex-1 bg-np-bg" behavior={Platform.OS === 'ios' ? 'padding' : undefined}>
      <Hero back title={t('Welcome back')} subtitle={expired ? t('Please sign in again. Your progress on this phone is kept and will sync.') : t('Log in to continue your journey.')} />
      <Screen className="pt-2">
        <OfflineNote text={t('You need internet to sign in. Connect and try again — after that, Rihla works offline.')} />
        <Field label={t('Email')} value={email} onChangeText={setEmail} keyboardType="email-address" autoCapitalize="none" autoComplete="email" textContentType="emailAddress" />
        <Field label={t('Password')} value={password} onChangeText={setPassword} secureTextEntry autoComplete="password" textContentType="password" onSubmitEditing={submit} />
        {error ? (
          <Text className="text-[15px] text-np-danger" accessibilityLiveRegion="assertive">
            {error}
          </Text>
        ) : null}
        <Button title={t('Log in')} onPress={submit} loading={busy} disabled={!email || !password || !online} />
        <Pressable onPress={() => WebBrowser.openBrowserAsync(LINKS.forgotPassword)} className="self-center py-2" accessibilityRole="link">
          <Text weight="bold" className="text-np-primary-text">{t('Forgot your password?')}</Text>
        </Pressable>
        <View className="flex-row justify-center gap-1">
          <Text className="text-np-text-muted">{t('New to Rihla?')}</Text>
          <Pressable onPress={() => router.replace('/register')} accessibilityRole="link">
            <Text weight="bold" className="text-np-primary-text">{t('Create account')}</Text>
          </Pressable>
        </View>
      </Screen>
    </KeyboardAvoidingView>
  );
}
