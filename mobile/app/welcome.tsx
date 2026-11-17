import { Image } from 'expo-image';
import { router } from 'expo-router';
import { View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

import { LanguageSwitch } from '@/components/LanguageSwitch';
import { Button, IconTile, Text } from '@/components/ui';
import { useT } from '@/i18n';

/** First screen (bundled with the app, works offline): what Rihla is, then sign up or log in. */
export default function Welcome() {
  const t = useT();
  const insets = useSafeAreaInsets();
  const points = [
    ['map', t('Step-by-step journeys'), t('Short lessons that take you from the basics of faith to prayer, family and everyday life — one calm step at a time.')],
    ['calendar', t('Daily tasks and streaks'), t('Prayers, adhkar and good habits in one simple list. Tick them off each day and watch your streak grow.')],
    ['cloud-off', t('Works without internet'), t('Download your lessons once, then keep learning anywhere — no data needed.')],
  ];

  return (
    <View className="flex-1 bg-np-hero" style={{ paddingTop: insets.top + 12, paddingBottom: insets.bottom + 16 }}>
      <View className="flex-row items-center justify-between px-5">
        <View className="flex-row items-center gap-2.5">
          <Image source={require('../assets/logo.png')} style={{ width: 40, height: 40 }} accessibilityIgnoresInvertColors />
          <Text weight="extra" className="text-xl text-white">Rihla</Text>
        </View>
        <LanguageSwitch onHero />
      </View>

      <View className="flex-1 justify-center gap-6 px-6">
        <Text weight="extra" className="text-[13px] uppercase tracking-wider text-np-hero-accent">{t('For new Muslims · in Amharic')}</Text>
        <Text weight="extra" className="text-[32px] leading-[40px] text-white">{t('Start your journey today')}</Text>
        <View className="gap-4">
          {points.map(([icon, title, text]) => (
            <View key={title} className="flex-row gap-3.5">
              <IconTile name={icon} size={44} tone="accent" />
              <View className="flex-1 gap-1">
                <Text weight="extra" className="text-base text-white">{title}</Text>
                <Text className="text-[14px] leading-[21px] text-white/70">{text}</Text>
              </View>
            </View>
          ))}
        </View>
      </View>

      <View className="gap-3 px-5">
        <Button title={t('Create account')} onPress={() => router.push('/register')} className="bg-np-hero-accent" />
        <Button title={t('Log in')} variant="ghost" onPress={() => router.push('/login')} className="border border-white/30" />
      </View>
    </View>
  );
}
