import { Image } from 'expo-image';
import { router } from 'expo-router';
import { useRef, useState } from 'react';
import { Pressable, ScrollView, useWindowDimensions, View, type ScrollViewInstance } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

import { Icon } from '@/components/Icon';
import { LanguageSwitch } from '@/components/LanguageSwitch';
import { Button, Text } from '@/components/ui';
import { useT } from '@/i18n';
import { useTheme } from '@/theme/theme';

/**
 * First screen (bundled with the app, works offline): who Rihla is for, three
 * slides to swipe through, then sign up or log in.
 */
export default function Welcome() {
  const t = useT();
  const { c } = useTheme();
  const insets = useSafeAreaInsets();
  const { width } = useWindowDimensions();
  const scroller = useRef<ScrollViewInstance>(null);
  const [at, setAt] = useState(0);

  const slides = [
    { icon: 'map', title: t('A clear path from your first day'), text: t('No need to know where to start. Rihla begins with what a new revert needs first, then builds lesson by lesson: faith, purity, prayer, fasting and the rest.') },
    { icon: 'calendar', title: t('Daily tasks and streaks'), text: t('Prayers, adhkar and good habits in one simple list. Tick them off each day and watch your streak grow.') },
    { icon: 'cloud-off', title: t('Works without internet'), text: t('Download your lessons once, then keep learning anywhere — no data needed.') },
  ];

  const goTo = (i: number) => {
    scroller.current?.scrollTo({ x: i * width, animated: true });
    setAt(i);
  };

  return (
    <View className="flex-1 bg-np-hero" style={{ paddingTop: insets.top + 12, paddingBottom: insets.bottom + 16 }}>
      <View className="flex-row items-center justify-between px-5">
        <View className="flex-row items-center gap-2.5">
          <Image source={require('../assets/logo.png')} style={{ width: 40, height: 40 }} accessibilityIgnoresInvertColors />
          <Text weight="extra" className="text-xl text-white">Rihla</Text>
        </View>
        <LanguageSwitch onHero />
      </View>

      <View className="gap-3 px-6 pt-10">
        <Text weight="extra" className="text-[13px] uppercase tracking-wider text-np-hero-accent">{t('For new reverts · in Amharic')}</Text>
        <Text weight="extra" className="text-[30px] leading-[38px] text-white">{t('Learn Islam step by step, from your first day')}</Text>
      </View>

      <ScrollView
        ref={scroller}
        horizontal
        pagingEnabled
        showsHorizontalScrollIndicator={false}
        onMomentumScrollEnd={(e) => setAt(Math.round(e.nativeEvent.contentOffset.x / width))}
        className="flex-1"
        accessibilityRole="adjustable"
      >
        {slides.map((slide) => (
          <View key={slide.icon} style={{ width }} className="justify-center gap-5 px-6">
            <View className="h-20 w-20 items-center justify-center rounded-[26px] bg-white/10">
              <Icon name={slide.icon} size={38} color={c.heroAccent} />
            </View>
            <Text weight="extra" className="text-[22px] leading-[30px] text-white">{slide.title}</Text>
            <Text className="text-[16px] leading-[25px] text-white/75">{slide.text}</Text>
          </View>
        ))}
      </ScrollView>

      <View className="flex-row justify-center gap-2 pb-6">
        {slides.map((slide, i) => (
          <Pressable
            key={slide.icon}
            onPress={() => goTo(i)}
            accessibilityRole="button"
            accessibilityLabel={`${i + 1} / ${slides.length}`}
            accessibilityState={{ selected: at === i }}
            hitSlop={8}
            className={`h-2.5 rounded-full ${at === i ? 'w-7 bg-np-hero-accent' : 'w-2.5 bg-white/30'}`}
          />
        ))}
      </View>

      <View className="gap-3 px-5">
        {at < slides.length - 1 ? (
          <Button title={t('Next')} variant="onHero" icon="arrow-right" onPress={() => goTo(at + 1)} />
        ) : null}
        <Button title={t('Create account')} onPress={() => router.push('/register')} variant="accent" />
        {at === slides.length - 1 ? (
          <Button title={t('Log in')} variant="onHero" onPress={() => router.push('/login')} />
        ) : (
          <Pressable onPress={() => router.push('/login')} accessibilityRole="link" className="items-center py-2">
            <Text weight="bold" className="text-white/80">{t('I already have an account — Log in')}</Text>
          </Pressable>
        )}
      </View>
    </View>
  );
}
