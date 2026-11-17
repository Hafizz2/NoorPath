import * as Clipboard from 'expo-clipboard';
import { router } from 'expo-router';
import { useEffect, useMemo, useState } from 'react';
import { Linking, Pressable, ScrollView, View } from 'react-native';

import { api } from '@/api/client';
import { Icon } from '@/components/Icon';
import { PickerField } from '@/components/PickerSheet';
import { Display, HERO_OVERLAP, HeroButton, HeroPanel, NoorCard, Press } from '@/components/noor';
import { Text } from '@/components/ui';
import { kvGet, kvSet } from '@/db/database';
import { useT } from '@/i18n';
import { userStore } from '@/learner/local';
import { isOnline } from '@/net/network';
import { useTheme } from '@/theme/theme';

type Mentor = { id: number; name: string; phone: string; telegram: string | null; telegram_url: string | null; address: string | null; city_id: number | null; city: string | null };
type MentorList = { data: Mentor[]; cities: { id: number; name: string }[] };

/**
 * Mentors near you (web: pages/mentors). Comes from the server; the last
 * list is kept on the phone so it still shows offline.
 */
export default function Mentors() {
  const t = useT();
  const { c } = useTheme();
  const me = userStore.use();
  const [list, setList] = useState<MentorList | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [city, setCity] = useState<string>('');
  const [copied, setCopied] = useState<number | null>(null);

  useEffect(() => {
    (async () => {
      const saved = await kvGet<MentorList | null>('mentors', null);
      if (saved) setList(saved);
      try {
        if (!isOnline()) throw new Error('offline');
        const fresh = await api<MentorList>('/mentors');
        setList(fresh);
        await kvSet('mentors', fresh);
      } catch {
        if (!saved) setError(t('You are offline. Connect to the internet and try again.'));
      }
    })();
  }, []); // eslint-disable-line react-hooks/exhaustive-deps

  // Start on the learner's own city when mentors are listed there.
  useEffect(() => {
    if (list && me?.city_id && list.cities.some((x) => x.id === me.city_id)) setCity(String(me.city_id));
  }, [list, me?.city_id]);

  const shown = useMemo(() => (list?.data ?? []).filter((m) => !city || String(m.city_id) === city), [list, city]);

  const copy = async (m: Mentor) => {
    await Clipboard.setStringAsync(m.phone);
    setCopied(m.id);
    setTimeout(() => setCopied((id) => (id === m.id ? null : id)), 2000);
  };

  return (
    <ScrollView className="flex-1 bg-np-bg" contentContainerStyle={{ paddingBottom: 40 }}>
      <HeroPanel>
        <View className="flex-row items-center">
          <HeroButton icon="chevron-left" label={t('Back to profile')} onPress={() => (router.canGoBack() ? router.back() : router.replace('/(tabs)/profile'))} />
        </View>
        <View className="gap-1.5">
          <Display size={30} className="text-np-on-hero">{t('Mentors')}</Display>
          <Text className="text-[15px] leading-[22px] text-white/70">{t('Brothers and sisters near you, happy to help.')}</Text>
        </View>
      </HeroPanel>

      <View className="gap-[18px] px-5" style={{ marginTop: -HERO_OVERLAP }}>
        {list && list.cities.length > 1 ? (
          <PickerField
            label=""
            value={city}
            options={[{ value: '', label: t('All cities') }, ...list.cities.map((x) => ({ value: String(x.id), label: x.name }))]}
            onChange={setCity}
            placeholder={t('All cities')}
            searchable
            icon="map-pin"
          />
        ) : null}

        {!list && !error ? (
          <>
            <View className="h-[120px] rounded-2xl bg-np-surface-2" />
            <View className="h-[120px] rounded-2xl bg-np-surface-2" />
          </>
        ) : null}
        {error ? (
          <NoorCard style={{ padding: 16 }}>
            <Text className="text-[14px] text-np-heart">{error}</Text>
          </NoorCard>
        ) : null}
        {list && !shown.length ? (
          <NoorCard style={{ padding: 22, alignItems: 'center' }}>
            <Text className="text-center text-np-text-muted">{t('No mentors listed here yet — check back soon.')}</Text>
          </NoorCard>
        ) : null}

        {shown.map((m) => (
          <NoorCard key={m.id} style={{ padding: 16, gap: 12 }}>
            <View className="flex-row items-center gap-3">
              <View className="h-[46px] w-[46px] items-center justify-center rounded-full bg-np-primary-soft">
                <Text weight="extra" className="text-[18px]">{m.name.charAt(0)}</Text>
              </View>
              <View className="min-w-0 flex-1 gap-0.5">
                <Text weight="extra" className="text-[16px]">{m.name}</Text>
                <Text className="text-[13px] text-np-text-muted">{m.address ? `${m.city ?? ''} · ${m.address}` : (m.city ?? '')}</Text>
              </View>
            </View>
            <Pressable
              onPress={() => copy(m)}
              accessibilityRole="button"
              accessibilityLabel={t('Copy :phone', { phone: m.phone })}
              className="h-[46px] flex-row items-center justify-center gap-2 rounded-xl border border-np-border bg-np-surface-2"
            >
              <Text weight="bold" className="text-[15px]">{m.phone}</Text>
              {copied === m.id ? <Text className="text-[13px] text-np-primary-text">{t('Copied!')}</Text> : <Icon name="copy" size={16} color={c.textMuted} />}
            </Pressable>
            <View className="flex-row gap-2">
              <Press
                onPress={() => Linking.openURL('tel:' + m.phone.replace(/[^0-9+]/g, ''))}
                accessibilityRole="button"
                style={{ flex: 1, height: 46, borderRadius: 12, backgroundColor: c.primary, flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 8 }}
                pressedStyle={{ backgroundColor: c.primaryPress }}
              >
                <Icon name="phone" size={18} color={c.onPrimary} />
                <Text weight="bold" style={{ fontSize: 16, color: c.onPrimary }}>{t('Call')}</Text>
              </Press>
              {m.telegram_url ? (
                <Press
                  onPress={() => Linking.openURL(m.telegram_url!)}
                  accessibilityRole="button"
                  accessibilityLabel={t('Message :name on Telegram', { name: m.name })}
                  style={{ flex: 1, height: 46, borderRadius: 12, backgroundColor: c.telegram, flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 8 }}
                  pressedStyle={{ opacity: 0.9 }}
                >
                  <Icon name="send" size={18} color="#FFFFFF" />
                  <Text weight="bold" style={{ fontSize: 16, color: '#FFFFFF' }}>Telegram</Text>
                </Press>
              ) : null}
            </View>
          </NoorCard>
        ))}
      </View>
    </ScrollView>
  );
}
