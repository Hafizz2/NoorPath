import * as WebBrowser from 'expo-web-browser';
import { router } from 'expo-router';
import { useEffect, useMemo, useState } from 'react';
import { KeyboardAvoidingView, Platform, Pressable, View } from 'react-native';

import { api, firstError, OfflineError } from '@/api/client';
import { register } from '@/auth/session';
import { Icon } from '@/components/Icon';
import { PickerField } from '@/components/PickerSheet';
import { shahadaFields, ShahadaChooser } from '@/components/ShahadaChooser';
import { Button, Field, Hero, OfflineNote, Screen, Text } from '@/components/ui';
import { LINKS } from '@/config';
import { useT } from '@/i18n';
import { useNetwork } from '@/net/network';
import { useTheme } from '@/theme/theme';

type City = { id: number; name: string };

/** Sign-up needs internet (the account is made on the server); the same fields as the web. */
export default function Register() {
  const t = useT();
  const { c } = useTheme();
  const { online } = useNetwork();
  const [form, setForm] = useState({ name: '', email: '', phone: '', password: '' });
  const [city, setCity] = useState<string | null>(null); // a city id, or "other"
  const [cityOther, setCityOther] = useState('');
  const [cities, setCities] = useState<City[]>([]);
  const [shahada, setShahada] = useState<string | null>(null);
  const [agreed, setAgreed] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);
  const set = (key: keyof typeof form) => (value: string) => setForm((f) => ({ ...f, [key]: value }));

  useEffect(() => {
    if (online && !cities.length) api<{ data: City[] }>('/cities', { auth: false }).then((r) => setCities(r.data)).catch(() => undefined);
  }, [online, cities.length]);

  const cityOptions = useMemo(
    () => [...cities.map((city) => ({ value: String(city.id), label: city.name })), { value: 'other', label: t('Other — my city is not listed') }],
    [cities, t],
  );

  const cityReady = city === 'other' ? cityOther.trim().length >= 2 : !!city;
  const ready = form.name && form.email && form.phone && form.password.length >= 8 && cityReady && shahada && agreed && online;

  const submit = async () => {
    if (!city || !shahada) return;
    setError(null);
    setBusy(true);
    try {
      await register({
        ...form,
        ...(city === 'other' ? { city_other: cityOther.trim() } : { city_id: Number(city) }),
        ...shahadaFields(shahada),
      });
      router.replace('/');
    } catch (e) {
      setError(e instanceof OfflineError ? t('You need internet to create your account. Connect and try again — after that, Rihla works offline.') : firstError(e));
    } finally {
      setBusy(false);
    }
  };

  return (
    <KeyboardAvoidingView className="flex-1 bg-np-bg" behavior={Platform.OS === 'ios' ? 'padding' : undefined}>
      <Hero back title={t('Create account')} subtitle={t('It takes a minute to sign up. Your first lesson is waiting.')} />
      <Screen className="pt-2">
        <OfflineNote text={t('You need internet to create your account. Connect and try again — after that, Rihla works offline.')} />
        <Field label={t('Your name')} value={form.name} onChangeText={set('name')} autoComplete="name" />
        <Field label={t('Email')} value={form.email} onChangeText={set('email')} keyboardType="email-address" autoCapitalize="none" autoComplete="email" />
        <Field label={t('Phone number')} value={form.phone} onChangeText={set('phone')} keyboardType="phone-pad" autoComplete="tel" placeholder="+251 9XX XXX XXX" />

        <PickerField
          label={t('City you live in')}
          value={city}
          options={cityOptions}
          onChange={setCity}
          placeholder={cities.length ? t('Choose your city') : online ? t('Loading…') : t('Choose your city')}
          searchable
          icon="map-pin"
        />
        {city === 'other' ? (
          <Field label="" value={cityOther} onChangeText={setCityOther} placeholder={t('Type the name of your city or town')} maxLength={60} autoComplete="postal-address-locality" />
        ) : null}

        <ShahadaChooser onChange={setShahada} />

        <Field label={t('Password')} value={form.password} onChangeText={set('password')} secureTextEntry autoComplete="new-password" placeholder={t('At least 8 characters')} />

        <Pressable onPress={() => setAgreed(!agreed)} accessibilityRole="checkbox" accessibilityState={{ checked: agreed }} className="flex-row items-start gap-3 py-1">
          <View className={`mt-0.5 h-6 w-6 items-center justify-center rounded-md border-2 ${agreed ? 'border-np-primary bg-np-primary' : 'border-np-border-strong'}`}>
            {agreed ? <Icon name="check" size={16} color={c.onPrimary} /> : null}
          </View>
          <Text className="flex-1 text-[14px] leading-[21px] text-np-text-muted">
            {t('I agree to the')}{' '}
            <Text weight="bold" className="text-np-primary-text" onPress={() => WebBrowser.openBrowserAsync(LINKS.terms)}>{t('Terms of use')}</Text>{' '}
            {t('and the')}{' '}
            <Text weight="bold" className="text-np-primary-text" onPress={() => WebBrowser.openBrowserAsync(LINKS.privacy)}>{t('Privacy Policy')}</Text>
          </Text>
        </Pressable>

        {error ? <Text className="text-[15px] text-np-danger" accessibilityLiveRegion="assertive">{error}</Text> : null}
        <Button title={t('Create account')} onPress={submit} loading={busy} disabled={!ready} />
      </Screen>
    </KeyboardAvoidingView>
  );
}
