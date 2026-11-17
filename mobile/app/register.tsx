import * as WebBrowser from 'expo-web-browser';
import { router } from 'expo-router';
import { useEffect, useState } from 'react';
import { KeyboardAvoidingView, Modal, Platform, Pressable, ScrollView, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

import { api, firstError, OfflineError } from '@/api/client';
import { register } from '@/auth/session';
import { Icon } from '@/components/Icon';
import { Button, Field, Hero, OfflineNote, Screen, Segmented, Text } from '@/components/ui';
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
  const [form, setForm] = useState({ name: '', email: '', phone: '', password: '', islam_amount: '', islam_unit: 'months' as 'months' | 'years' });
  const [city, setCity] = useState<City | null>(null);
  const [cities, setCities] = useState<City[]>([]);
  const [picking, setPicking] = useState(false);
  const [agreed, setAgreed] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);
  const set = (key: keyof typeof form) => (value: string) => setForm((f) => ({ ...f, [key]: value }));

  useEffect(() => {
    if (online && !cities.length) api<{ data: City[] }>('/cities', { auth: false }).then((r) => setCities(r.data)).catch(() => undefined);
  }, [online, cities.length]);

  const ready = form.name && form.email && form.phone && form.password.length >= 8 && city && form.islam_amount !== '' && agreed && online;

  const submit = async () => {
    if (!city) return;
    setError(null);
    setBusy(true);
    try {
      await register({ ...form, city_id: city.id, islam_amount: Number(form.islam_amount) || 0 });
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
        <Field label={t('Phone')} value={form.phone} onChangeText={set('phone')} keyboardType="phone-pad" autoComplete="tel" />

        <View className="gap-1.5">
          <Text weight="bold" className="text-sm text-np-text-muted">{t('City')}</Text>
          <Pressable
            onPress={() => setPicking(true)}
            disabled={!cities.length}
            accessibilityRole="button"
            className="min-h-[52px] flex-row items-center rounded-2xl border border-np-border bg-np-surface px-4"
          >
            <Text className={`flex-1 text-base ${city ? '' : 'text-np-text-faint'}`}>{city?.name ?? t('Choose your city')}</Text>
            <Icon name="chevron-down" size={18} color={c.textFaint} />
          </Pressable>
        </View>

        <View className="gap-1.5">
          <Text weight="bold" className="text-sm text-np-text-muted">{t('How long have you been Muslim?')}</Text>
          <View className="flex-row gap-2">
            <View className="w-24">
              <Field label="" value={form.islam_amount} onChangeText={(v) => set('islam_amount')(v.replace(/[^0-9]/g, ''))} keyboardType="number-pad" maxLength={3} />
            </View>
            <View className="flex-1 justify-end pb-0.5">
              <Segmented
                value={form.islam_unit}
                onChange={(v) => setForm((f) => ({ ...f, islam_unit: v }))}
                options={[
                  { value: 'months', label: t('Months') },
                  { value: 'years', label: t('Years') },
                ]}
              />
            </View>
          </View>
        </View>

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

      <CityPicker visible={picking} cities={cities} onClose={() => setPicking(false)} onPick={(picked) => (setCity(picked), setPicking(false))} />
    </KeyboardAvoidingView>
  );
}

function CityPicker({ visible, cities, onClose, onPick }: { visible: boolean; cities: City[]; onClose: () => void; onPick: (c: City) => void }) {
  const t = useT();
  const insets = useSafeAreaInsets();
  return (
    <Modal visible={visible} animationType="slide" transparent onRequestClose={onClose}>
      <Pressable className="flex-1 bg-black/45" onPress={onClose} accessibilityLabel={t('Close')} />
      <View className="max-h-[70%] rounded-t-[24px] bg-np-surface px-5 pt-4" style={{ paddingBottom: insets.bottom + 12 }}>
        <Text weight="extra" className="mb-2 text-lg">{t('Choose your city')}</Text>
        <ScrollView>
          {cities.map((city) => (
            <Pressable key={city.id} onPress={() => onPick(city)} className="min-h-[48px] justify-center border-b border-np-border" accessibilityRole="button">
              <Text className="text-base">{city.name}</Text>
            </Pressable>
          ))}
        </ScrollView>
      </View>
    </Modal>
  );
}
