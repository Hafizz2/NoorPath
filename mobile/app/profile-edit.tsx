import { router } from 'expo-router';
import { useMemo, useState } from 'react';
import { KeyboardAvoidingView, Platform } from 'react-native';

import { firstError, OfflineError } from '@/api/client';
import { updateProfile } from '@/auth/session';
import { PickerField } from '@/components/PickerSheet';
import { BORN_MUSLIM, shahadaFields, ShahadaChooser } from '@/components/ShahadaChooser';
import { Button, Card, Field, Hero, OfflineNote, Screen, Text } from '@/components/ui';
import { getCities } from '@/content/repo';
import { useT } from '@/i18n';
import { userStore } from '@/learner/local';
import { useData } from '@/lib/useData';
import { useNetwork } from '@/net/network';

/** "Edit my details": name, phone, city and shahada date — the same form as the web profile. */
export default function ProfileEdit() {
  const t = useT();
  const { online } = useNetwork();
  const user = userStore.use();
  const cities = useData(getCities) ?? [];

  const [name, setName] = useState(user?.name ?? '');
  const [phone, setPhone] = useState(user?.phone ?? '');
  const [city, setCity] = useState<string | null>(user?.city_id ? String(user.city_id) : null); // a city id, or "other"
  const [cityOther, setCityOther] = useState('');
  const [shahada, setShahada] = useState<string | null>(user?.born_muslim ? BORN_MUSLIM : (user?.muslim_since ?? null));
  const [error, setError] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);

  const cityOptions = useMemo(() => {
    const list = cities.map((c) => ({ value: String(c.id), label: c.name }));
    // Their city may be one they typed in that the team hasn't reviewed yet: still show it.
    if (user?.city_id && !list.some((o) => o.value === String(user.city_id))) {
      list.unshift({ value: String(user.city_id), label: user.city_name ?? t('My city') });
    }
    return [...list, { value: 'other', label: t('Other — my city is not listed') }];
  }, [cities, user?.city_id, user?.city_name, t]);

  const cityReady = city === 'other' ? cityOther.trim().length >= 2 : !!city;
  const ready = name.trim() && phone.trim() && cityReady && shahada && online;

  const save = async () => {
    if (!city || !shahada) return;
    setError(null);
    setBusy(true);
    try {
      await updateProfile({
        name,
        phone,
        ...(city === 'other' ? { city_other: cityOther.trim() } : { city_id: Number(city) }),
        ...shahadaFields(shahada),
      });
      router.back();
    } catch (e) {
      setError(e instanceof OfflineError ? t('You are offline. Connect to the internet and try again.') : firstError(e));
    } finally {
      setBusy(false);
    }
  };

  return (
    <KeyboardAvoidingView className="flex-1 bg-np-bg" behavior={Platform.OS === 'ios' ? 'padding' : undefined}>
      <Hero back eyebrow={t('Profile')} title={t('Edit my details')} subtitle={t('A few details so we can guide you better. This stays private.')} />
      <Screen className="pt-2">
        <OfflineNote />
        <Card className="gap-4">
          <Field label={t('Full name')} value={name} onChangeText={setName} autoComplete="name" placeholder={t('Your full name')} />
          <Field label={t('Phone number')} value={phone} onChangeText={setPhone} keyboardType="phone-pad" autoComplete="tel" placeholder="+251 9XX XXX XXX" />
          <PickerField label={t('City you live in')} value={city} options={cityOptions} onChange={setCity} placeholder={t('Choose your city')} searchable icon="map-pin" />
          {city === 'other' ? (
            <Field label="" value={cityOther} onChangeText={setCityOther} placeholder={t('Type the name of your city or town')} maxLength={60} autoComplete="postal-address-locality" />
          ) : null}
        </Card>

        <ShahadaChooser initial={user?.muslim_since ?? null} bornMuslim={!!user?.born_muslim} onChange={setShahada} />

        {error ? <Text className="text-[15px] text-np-danger" accessibilityLiveRegion="assertive">{error}</Text> : null}
        <Button title={t('Save')} onPress={save} loading={busy} disabled={!ready} />
      </Screen>
    </KeyboardAvoidingView>
  );
}
