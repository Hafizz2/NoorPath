import { Image } from 'expo-image';
import { router } from 'expo-router';
import { useCallback, useEffect, useRef, useState } from 'react';
import { View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

import { OfflineError } from '@/api/client';
import { install, StorageFullError, type InstallProgress } from '@/content/installer';
import { startContentUpdates } from '@/content/updates';
import { Icon } from '@/components/Icon';
import { Button, fileSize, Text } from '@/components/ui';
import { useT } from '@/i18n';
import { checkOnline, useNetwork } from '@/net/network';
import { startSync } from '@/sync/engine';
import { useTheme } from '@/theme/theme';

/**
 * First run after signing in: downloads the lessons, pictures and the first
 * unit's recordings, then opens the home screen. If it's interrupted (no
 * connection, app closed), it carries on from where it stopped next time.
 */
export default function Setup() {
  const t = useT();
  const { c } = useTheme();
  const insets = useSafeAreaInsets();
  const { online } = useNetwork();
  const [progress, setProgress] = useState<InstallProgress | null>(null);
  const [problem, setProblem] = useState<'offline' | 'storage' | 'error' | null>(null);
  const [needed, setNeeded] = useState(0);
  const running = useRef(false);

  const run = useCallback(async () => {
    if (running.current) return;
    running.current = true;
    setProblem(null);
    try {
      if (!(await checkOnline())) throw new OfflineError();
      await install('setup', setProgress);
      startSync();
      startContentUpdates();
      router.replace('/(tabs)');
    } catch (error) {
      if (error instanceof StorageFullError) {
        setNeeded(error.neededBytes);
        setProblem('storage');
      } else setProblem(error instanceof OfflineError ? 'offline' : 'error');
    } finally {
      running.current = false;
    }
  }, []);

  useEffect(() => {
    run();
  }, [run]);

  // Connection back: carry on by itself.
  useEffect(() => {
    if (online && problem === 'offline') run();
  }, [online, problem, run]);

  const steps = [
    { key: 'lessons', label: t('Downloading lessons…') },
    { key: 'media', label: t('Downloading pictures and recordings…') },
    { key: 'preparing', label: t('Preparing your journey…') },
  ];
  const order = ['manifest', 'lessons', 'media', 'preparing', 'done'];
  const at = order.indexOf(progress?.step ?? 'manifest');
  const value = progress && progress.totalBytes > 0 ? progress.doneBytes / progress.totalBytes : 0;

  return (
    <View className="flex-1 bg-np-hero px-6" style={{ paddingTop: insets.top + 40, paddingBottom: insets.bottom + 24 }}>
      <View className="flex-1 justify-center gap-8">
        <Image source={require('../assets/logo.png')} style={{ width: 88, height: 88 }} />
        <View className="gap-2">
          <Text weight="extra" className="text-[28px] leading-[34px] text-white" accessibilityRole="header">
            {t('Setting up Rihla…')}
          </Text>
          <Text className="text-[15px] leading-[22px] text-white/70">
            {t('We are saving your lessons on this phone, so you can learn without internet.')}
          </Text>
        </View>

        <View className="gap-3">
          <View className="h-3 overflow-hidden rounded-full bg-white/15" accessibilityRole="progressbar" accessibilityValue={{ min: 0, max: 100, now: Math.round(value * 100) }}>
            <View className="h-full rounded-full bg-np-hero-accent" style={{ width: `${Math.max(4, value * 100)}%` }} />
          </View>
          {progress && progress.totalBytes > 0 ? (
            <Text weight="bold" className="text-[13px] text-white/60">{`${fileSize(progress.doneBytes)} / ${fileSize(progress.totalBytes)}`}</Text>
          ) : null}
        </View>

        <View className="gap-3.5">
          {steps.map((step, i) => {
            const state = at > i + 1 ? 'done' : at === i + 1 ? 'active' : 'waiting';
            return (
              <View key={step.key} className="flex-row items-center gap-3">
                <View className={`h-7 w-7 items-center justify-center rounded-full ${state === 'done' ? 'bg-np-hero-accent' : 'bg-white/10'}`}>
                  {state === 'done' ? <Icon name="check" size={16} color="#0B1220" /> : <View className={`h-2 w-2 rounded-full ${state === 'active' ? 'bg-np-hero-accent' : 'bg-white/30'}`} />}
                </View>
                <Text weight={state === 'active' ? 'extra' : 'regular'} className={`text-[15px] ${state === 'waiting' ? 'text-white/50' : 'text-white'}`}>
                  {step.label}
                </Text>
              </View>
            );
          })}
        </View>
      </View>

      {problem ? (
        <View className="gap-3 rounded-2xl bg-white/10 p-4">
          <View className="flex-row items-center gap-2">
            <Icon name={problem === 'offline' ? 'wifi-off' : 'info'} size={18} color={c.heroAccent} />
            <Text weight="bold" className="flex-1 text-[15px] text-white">
              {problem === 'offline'
                ? t('No internet connection. Setup will continue where it stopped as soon as you are back online.')
                : problem === 'storage'
                  ? t('Your phone needs :size more free space. Free some space and try again.', { size: fileSize(needed) })
                  : t('Something went wrong while downloading. Your progress is saved.')}
            </Text>
          </View>
          <Button title={t('Try again')} onPress={run} className="bg-np-hero-accent" />
        </View>
      ) : null}
    </View>
  );
}
