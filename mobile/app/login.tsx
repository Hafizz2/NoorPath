import * as WebBrowser from 'expo-web-browser';
import { router, useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { Pressable, View } from 'react-native';
import { KeyboardAwareScrollView } from 'react-native-keyboard-controller';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

import { ApiError, firstError, OfflineError } from '@/api/client';
import { signIn } from '@/auth/session';
import { LanguageSwitch } from '@/components/LanguageSwitch';
import { Logo } from '@/components/Logo';
import { Display, Eyebrow, HERO_OVERLAP, HeroButton, HeroPanel, NoorCard, PrimaryButton } from '@/components/noor';
import { Field, OfflineNote, Text } from '@/components/ui';
import { LINKS } from '@/config';
import { useT } from '@/i18n';
import { useNetwork } from '@/net/network';

/** Log in — the same screen as the web's /app/login: logo on the teal header, then the form card. */
export default function Login() {
  const t = useT();
  const insets = useSafeAreaInsets();
  const { expired } = useLocalSearchParams<{ expired?: string }>();
  const { online } = useNetwork();
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [error, setError] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);

  const submit = async () => {
    if (!email || !password || busy) return;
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
    <KeyboardAwareScrollView
      bottomOffset={24}
      className="flex-1 bg-np-bg"
      contentContainerStyle={{ flexGrow: 1, paddingBottom: insets.bottom + 28 }}
      keyboardShouldPersistTaps="handled"
    >
      <HeroPanel bleed={22}>
        <View className="flex-row items-center justify-between">
          {router.canGoBack() ? <HeroButton icon="chevron-left" iconSize={20} label={t('Back')} onPress={() => router.back()} /> : <View />}
          <LanguageSwitch onHero />
        </View>
        {/* The first screen of the app: the logo is the welcome. */}
        <View className="items-center" style={{ marginTop: -8 }}>
          <Logo height={90} onHero />
        </View>
        <View className="gap-1.5 pt-1">
          <Eyebrow onHero>{t('Assalamu alaikum')}</Eyebrow>
          <Display size={34} className="text-np-on-hero">{t('Welcome back')}</Display>
          <Text className="text-[15px] leading-[22px] text-white/70">
            {expired ? t('Please sign in again. Your progress on this phone is kept and will sync.') : t('Assalamu alaikum. Pick up where you stopped.')}
          </Text>
        </View>
      </HeroPanel>

      <View className="flex-1 gap-[18px] px-[22px]" style={{ marginTop: -HERO_OVERLAP, zIndex: 2, elevation: 2 }}>
        <NoorCard style={{ padding: 20, gap: 16 }}>
          <Field
            label={t('Email')}
            icon="mail"
            value={email}
            onChangeText={setEmail}
            placeholder="you@example.com"
            keyboardType="email-address"
            autoCapitalize="none"
            autoComplete="email"
            textContentType="emailAddress"
          />
          <Field
            label={t('Password')}
            icon="lock"
            value={password}
            onChangeText={setPassword}
            placeholder={t('Your password')}
            secureTextEntry
            autoComplete="password"
            textContentType="password"
            onSubmitEditing={submit}
          />
          <Pressable onPress={() => WebBrowser.openBrowserAsync(LINKS.forgotPassword)} className="self-end py-1" accessibilityRole="link" hitSlop={8}>
            <Text weight="bold" className="text-[14px] text-np-primary-text">{t('Forgot password?')}</Text>
          </Pressable>
          {error ? (
            <Text className="text-[15px] text-np-danger" accessibilityLiveRegion="assertive">
              {error}
            </Text>
          ) : null}
          <PrimaryButton title={busy ? t('Loading…') : t('Log in')} onPress={submit} disabled={!email || !password || !online || busy} />
        </NoorCard>

        <OfflineNote text={t('You need internet to sign in. Connect and try again — after that, Rihla works offline.')} />

        <View className="flex-1" />
        <View className="flex-row flex-wrap justify-center gap-1">
          <Text className="text-[15px] text-np-text-muted">{t('New to Rihla?')}</Text>
          <Pressable onPress={() => router.replace('/register')} accessibilityRole="link">
            <Text weight="extra" className="text-[15px] text-np-primary-text">{t('Create an account')}</Text>
          </Pressable>
        </View>
        <Pressable onPress={() => router.push('/page/about')} accessibilityRole="link" className="self-center">
          <Text weight="bold" className="text-[14px] text-np-text-muted underline">{t('About us')}</Text>
        </Pressable>
      </View>
    </KeyboardAwareScrollView>
  );
}
