import { useAudioPlayer, useAudioPlayerStatus } from 'expo-audio';
import { Image } from 'expo-image';
import { useVideoPlayer, VideoView } from 'expo-video';
import { useEffect, useState } from 'react';
import { ActivityIndicator, Pressable, View } from 'react-native';

import { localMedia, mediaRow, mediaVersion, saveForOffline, type MediaRow } from '@/content/media';
import { SITE_URL } from '@/config';
import { useT } from '@/i18n';
import { useNetwork } from '@/net/network';
import { useTheme } from '@/theme/theme';

import { Icon } from './Icon';
import { fileSize, Text } from './ui';

/**
 * Where to load a picture or recording from: the copy on the phone if it was
 * downloaded, otherwise the server (only when online). null: not available
 * offline.
 */
export function useMediaUri(ref: string | null | undefined): string | null {
  mediaVersion.use();
  const { online } = useNetwork();
  if (!ref) return null;
  const local = localMedia(ref);
  if (local) return local;
  if (!online) return null;
  return ref.startsWith('http') ? ref : SITE_URL + (ref.startsWith('/') ? '' : '/') + ref;
}

export function Picture({
  src,
  height,
  aspect,
  rounded = 16,
  alt,
  fit = 'cover',
}: {
  src: string | null | undefined;
  height?: number;
  aspect?: number;
  rounded?: number;
  alt?: string;
  /** contain: lesson photos and diagrams are never cropped (web: .noor-photo). */
  fit?: 'cover' | 'contain';
}) {
  const uri = useMediaUri(src);
  const { c } = useTheme();
  const style = { width: '100%' as const, height, aspectRatio: height ? undefined : (aspect ?? 16 / 10), borderRadius: rounded, backgroundColor: fit === 'contain' ? c.surface : c.surface2 };
  if (!uri) {
    return (
      <View style={[style, { alignItems: 'center', justifyContent: 'center' }]} accessibilityLabel={alt}>
        <Icon name="cloud-off" size={22} color={c.textFaint} />
      </View>
    );
  }
  return <Image source={{ uri }} style={style} contentFit={fit} transition={150} accessibilityLabel={alt} accessible={!!alt} />;
}

/**
 * For a recording or video that wasn't downloaded automatically (too big for setup):
 * "Save for offline · 12 MB". Shown only online, and only until the file is on the phone.
 */
export function SaveForOffline({ src }: { src: string }) {
  const t = useT();
  const { c } = useTheme();
  const { online } = useNetwork();
  mediaVersion.use();
  const [row, setRow] = useState<MediaRow | null>(null);
  const [progress, setProgress] = useState<number | null>(null);
  const [failed, setFailed] = useState(false);

  useEffect(() => {
    mediaRow(src).then(setRow);
  }, [src]);

  if (!row || localMedia(src) || (!online && progress === null)) return null;

  const save = async () => {
    setFailed(false);
    setProgress(0);
    let done = 0;
    try {
      await saveForOffline(src, (delta) => {
        done += delta;
        setProgress(done / Math.max(1, row.bytes));
      });
    } catch {
      setFailed(true);
    }
    setProgress(null);
  };

  return (
    <Pressable
      onPress={save}
      disabled={progress !== null}
      accessibilityRole="button"
      className="flex-row items-center gap-2 self-start rounded-full bg-np-surface-2 px-3 py-2"
    >
      {progress !== null ? <ActivityIndicator size="small" color={c.textMuted} /> : <Icon name="download" size={15} color={c.primaryText} />}
      <Text weight="bold" className="text-xs text-np-text-muted">
        {progress !== null
          ? `${Math.round(progress * 100)}%`
          : failed
            ? t('Download failed. Try again')
            : t('Save for offline · :size', { size: fileSize(row.bytes) })}
      </Text>
    </Pressable>
  );
}

const time = (seconds: number) => {
  const s = Math.max(0, Math.floor(seconds || 0));
  return `${Math.floor(s / 60)}:${String(s % 60).padStart(2, '0')}`;
};

const RATES = [1, 0.75, 0.5];

/** A recording with play/pause, a progress bar and slower speeds (for memorising). */
export function AudioPlayer({ src, title, compact }: { src: string; title?: string | null; compact?: boolean }) {
  const t = useT();
  const { c } = useTheme();
  const uri = useMediaUri(src);
  const player = useAudioPlayer(uri ? { uri } : null);
  const status = useAudioPlayerStatus(player);
  const [rate, setRate] = useState(1);

  const toggle = () => (status.playing ? player.pause() : (status.currentTime >= status.duration - 0.2 && player.seekTo(0), player.play()));
  const cycleRate = () => {
    const next = RATES[(RATES.indexOf(rate) + 1) % RATES.length];
    setRate(next);
    player.setPlaybackRate(next);
  };

  if (!uri) {
    return (
      <View className="flex-row items-center gap-3 rounded-2xl bg-np-surface-2 p-4">
        <Icon name="cloud-off" size={20} color={c.textMuted} />
        <Text className="flex-1 text-sm text-np-text-muted">{t('This recording needs an internet connection.')}</Text>
      </View>
    );
  }

  const rateButton = (
    <Pressable onPress={cycleRate} accessibilityRole="button" accessibilityLabel={t('Speed')} className="h-[30px] min-w-[46px] items-center justify-center rounded-full border border-np-border px-2">
      <Text weight="extra" className="text-[13px]">{`${rate}×`}</Text>
    </Pressable>
  );

  if (compact) {
    return (
      <View className="flex-row items-center gap-2.5">
        <Pressable onPress={toggle} accessibilityRole="button" className="h-10 flex-row items-center gap-2 rounded-full bg-np-primary-soft px-4">
          <Icon name={status.playing ? 'pause' : 'volume'} size={16} color={c.primaryText} />
          <Text weight="extra" className="text-sm text-np-primary-text">{status.playing ? t('Pause') : t('Listen')}</Text>
        </Pressable>
        {rateButton}
      </View>
    );
  }

  const progress = status.duration ? status.currentTime / status.duration : 0;
  return (
    <View className="gap-2">
    <View className="flex-row items-center gap-3.5 rounded-2xl border border-np-border bg-np-surface px-4 py-3.5">
      <Pressable
        onPress={toggle}
        accessibilityRole="button"
        accessibilityLabel={status.playing ? t('Pause') : t('Play')}
        className="h-[52px] w-[52px] items-center justify-center rounded-full bg-np-primary"
      >
        <Icon name={status.playing ? 'pause' : 'play'} size={20} color={c.onPrimary} />
      </Pressable>
      <View className="flex-1 gap-2">
        <Text weight="bold" numberOfLines={1} className="text-[15px]">
          {title || t('Listen')}
        </Text>
        <View className="h-1.5 overflow-hidden rounded-full bg-np-surface-2">
          <View className="h-full rounded-full bg-np-accent" style={{ width: `${progress * 100}%` }} />
        </View>
        <View className="flex-row items-center justify-between">
          <Text weight="bold" className="text-xs text-np-text-muted">{`${time(status.currentTime)} / ${time(status.duration)}`}</Text>
          {rateButton}
        </View>
      </View>
    </View>
    <SaveForOffline src={src} />
    </View>
  );
}

/** An uploaded video (from the phone once downloaded), with the poster before it plays. */
export function VideoPlayer({ src, poster }: { src: string; poster?: string | null }) {
  const t = useT();
  const { c } = useTheme();
  const uri = useMediaUri(src);
  const player = useVideoPlayer(uri ? { uri } : null);
  if (!uri) {
    return (
      <View className="gap-2">
        {poster ? <Picture src={poster} aspect={16 / 9} /> : null}
        <View className="flex-row items-center gap-2 rounded-2xl bg-np-surface-2 p-4">
          <Icon name="wifi-off" size={18} color={c.textMuted} />
          <Text className="flex-1 text-sm text-np-text-muted">{t('Connect to the internet to watch this video.')}</Text>
        </View>
      </View>
    );
  }
  return (
    <View className="gap-2">
      <VideoView player={player} style={{ width: '100%', aspectRatio: 16 / 9, borderRadius: 16, backgroundColor: '#000' }} nativeControls contentFit="contain" />
      <SaveForOffline src={src} />
    </View>
  );
}
