import * as WebBrowser from 'expo-web-browser';
import { Fragment, useState } from 'react';
import { Pressable, ScrollView, View } from 'react-native';

import type { Block } from '@/content/types';
import { useT } from '@/i18n';
import { useNetwork } from '@/net/network';
import { useTheme } from '@/theme/theme';

import { Icon } from './Icon';
import { AudioPlayer, Picture, useMediaUri, VideoPlayer } from './media';
import { fileSize, Text } from './ui';
import { YouTubePlayer } from './YouTubePlayer';

/**
 * A lesson or guide article — the same blocks, in the same order and look,
 * as the web app (resources/views/partials/noor-article-blocks.blade.php).
 */
export function ArticleBlocks({ blocks, cover }: { blocks: Block[]; cover?: string | null }) {
  return (
    <View className="gap-6">
      {blocks.map((block, i) => (
        <Fragment key={i}>
          <BlockView block={block} cover={cover} />
        </Fragment>
      ))}
    </View>
  );
}

/** **bold** and line breaks, as the web app's noorRich(). */
export function Rich({ text, className, lead }: { text?: string | null; className?: string; lead?: boolean }) {
  if (!text) return null;
  const parts = String(text).split(/(\*\*.+?\*\*)/g);
  return (
    <Text className={`${lead ? 'text-[19px] leading-[30px] text-np-text' : 'text-[17px] leading-[28px] text-np-text-muted'} ${className ?? ''}`}>
      {parts.map((part, i) =>
        part.startsWith('**') && part.endsWith('**') ? (
          <Text key={i} weight="extra" className="text-np-text">
            {part.slice(2, -2)}
          </Text>
        ) : (
          part
        ),
      )}
    </Text>
  );
}

const isArabic = (text?: string | null) => /[؀-ۿ]/.test(text ?? '');

function BlockView({ block, cover }: { block: Block; cover?: string | null }) {
  const t = useT();
  const { c } = useTheme();

  switch (block.type) {
    case 'hero':
      return (
        <View className="gap-2.5 overflow-hidden rounded-[24px] bg-np-hero p-5 pt-24">
          <View className="absolute inset-0 opacity-35">
            <Picture src={block.image || cover} height={400} rounded={0} />
          </View>
          {block.eyebrow ? <Text weight="extra" className="text-[13px] uppercase tracking-wider text-np-hero-accent">{block.eyebrow}</Text> : null}
          <Text weight="extra" className="text-[30px] leading-[36px] text-np-on-hero">{block.title}</Text>
          <View className="flex-row flex-wrap gap-2">
            {block.read_time ? <Chip icon="clock" label={block.read_time} /> : null}
            {block.has_video ? <Chip icon="play" label={t('Video')} /> : null}
            {block.steps ? <Chip icon="droplet" label={t(':count steps', { count: block.steps })} /> : null}
          </View>
        </View>
      );

    case 'paragraph':
      return <Rich text={block.text} lead={!!block.lead} />;

    case 'heading':
      return <Text weight="extra" accessibilityRole="header" className="text-[24px] leading-[30px]">{block.text}</Text>;

    case 'quote':
      return (
        <View className="gap-2.5">
          <Text weight="extra" className="text-[56px] leading-[40px] text-np-accent">“</Text>
          <Text weight="bold" className="text-[21px] leading-[31px]">{block.text}</Text>
          {block.citation ? <Text weight="bold" className="text-[13px] text-np-primary-text">{block.citation}</Text> : null}
        </View>
      );

    case 'video':
      return <VideoBlock block={block} />;

    case 'step':
      return (
        <View className="gap-2.5">
          <View className="flex-row items-baseline gap-3">
            <Text weight="extra" className="min-w-[30px] text-[32px] leading-[36px] text-np-accent">{block.number}</Text>
            <Text weight="extra" className="flex-1 text-[19px] leading-[26px]">{block.title}</Text>
            {block.badge ? <Text weight="extra" className="text-xs text-np-primary-text">{block.badge}</Text> : null}
          </View>
          <Rich text={block.text} />
          {block.image ? <Picture src={block.image} alt={block.title} aspect={4 / 3} /> : null}
        </View>
      );

    case 'divider':
      return <View className="h-px bg-np-surface-2" />;

    case 'image':
      return (
        <View className="gap-2.5">
          <Picture src={block.url} alt={block.alt || block.caption} aspect={4 / 3} />
          {block.caption ? <Text className="text-[13px] leading-[19px] text-np-text-muted">{block.caption}</Text> : null}
        </View>
      );

    case 'note':
      return (
        <View className="gap-1.5 border-y border-np-primary py-4">
          <Text weight="extra" className="text-xs uppercase tracking-wider text-np-primary-text">{block.label || t('Good to know')}</Text>
          <Rich text={block.text} className="text-[16px] leading-[26px]" />
        </View>
      );

    case 'arabic':
      return (
        <View className="gap-2.5">
          <Text className="text-right text-[28px] leading-[52px] text-np-primary-text" style={{ writingDirection: 'rtl' }}>{block.arabic}</Text>
          {block.transliteration ? <Text className="text-[17px] italic leading-[27px] text-np-text-muted">{block.transliteration}</Text> : null}
          {block.translation ? <Text className="text-[17px] leading-[27px] text-np-text-muted">{`“${block.translation}”`}</Text> : null}
          {block.citation ? <Text weight="bold" className="text-[13px] text-np-primary-text">{block.citation}</Text> : null}
          {block.audio ? <AudioPlayer src={block.audio} compact /> : null}
        </View>
      );

    case 'audio':
      return (
        <View className="gap-2.5">
          <AudioPlayer src={block.audio} title={block.title} />
          {block.transcript ? <Disclosure title={t('Show the words')} text={block.transcript} /> : null}
        </View>
      );

    case 'gallery':
      return <Gallery images={block.images ?? []} caption={block.caption} />;

    case 'file':
      return <FileBlock block={block} />;

    case 'flashcards':
      return (
        <View className="gap-2.5">
          {block.title ? <Text weight="extra" className="text-[19px]">{block.title}</Text> : null}
          <View className="flex-row items-center gap-1.5">
            <Icon name="rotate-ccw" size={14} color={c.textMuted} />
            <Text className="text-[13px] text-np-text-muted">{t('Tap a card to flip it')}</Text>
          </View>
          <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 10 }}>
            {(block.cards ?? []).map((card: { front: string; back: string }, i: number) => (
              <FlipCard key={i} front={card.front} back={card.back} />
            ))}
          </ScrollView>
        </View>
      );

    case 'accordion':
      return (
        <View className="gap-2">
          {block.title ? <Text weight="extra" className="text-[19px]">{block.title}</Text> : null}
          {(block.items ?? []).map((item: { title: string; text: string }, i: number) => (
            <Disclosure key={i} title={item.title} text={item.text} />
          ))}
        </View>
      );

    case 'check':
      return <QuickCheck block={block} />;

    case 'list':
      return (
        <View className="gap-2.5 pl-1">
          {(block.items ?? []).map((item: { bold?: string; text: string }, i: number) => (
            <View key={i} className="flex-row gap-2.5">
              <Text className="text-[17px] leading-[27px] text-np-text-muted">•</Text>
              <Text className="flex-1 text-[17px] leading-[27px] text-np-text-muted">
                {item.bold ? <Text weight="extra" className="text-np-text">{item.bold + ' '}</Text> : null}
                <Rich text={item.text} />
              </Text>
            </View>
          ))}
        </View>
      );

    default:
      return null;
  }
}

function Chip({ icon, label }: { icon: string; label: string }) {
  const { c } = useTheme();
  return (
    <View className="h-[30px] flex-row items-center gap-1.5 rounded-full bg-white/10 px-3">
      <Icon name={icon} size={13} color={c.onHero} />
      <Text weight="bold" className="text-[13px] text-np-on-hero">{label}</Text>
    </View>
  );
}

function Disclosure({ title, text }: { title: string; text: string }) {
  const [open, setOpen] = useState(false);
  const { c } = useTheme();
  return (
    <View className="rounded-2xl border border-np-border bg-np-surface px-4">
      <Pressable onPress={() => setOpen(!open)} accessibilityRole="button" accessibilityState={{ expanded: open }} className="min-h-[52px] flex-row items-center gap-3 py-3">
        <Text weight="bold" className="flex-1 text-[15px]">{title}</Text>
        <View style={{ transform: [{ rotate: open ? '180deg' : '0deg' }] }}>
          <Icon name="chevron-down" size={18} color={c.textFaint} />
        </View>
      </Pressable>
      {open ? (
        <View className="pb-4">
          <Rich text={text} className="text-[15px] leading-[24px]" />
        </View>
      ) : null}
    </View>
  );
}

function FlipCard({ front, back }: { front: string; back: string }) {
  const [flipped, setFlipped] = useState(false);
  const text = flipped ? back : front;
  return (
    <Pressable
      onPress={() => setFlipped(!flipped)}
      accessibilityRole="button"
      accessibilityState={{ selected: flipped }}
      className={`h-[160px] w-[220px] items-center justify-center rounded-2xl border p-4 ${flipped ? 'border-np-primary bg-np-primary-soft' : 'border-np-border bg-np-surface'}`}
    >
      <Text weight="extra" className={`text-center ${isArabic(text) ? 'text-[28px] leading-[44px]' : 'text-[18px] leading-[26px]'}`}>
        {text}
      </Text>
    </Pressable>
  );
}

function Gallery({ images, caption }: { images: string[]; caption?: string }) {
  const [at, setAt] = useState(0);
  return (
    <View className="gap-2.5">
      <ScrollView
        horizontal
        pagingEnabled
        showsHorizontalScrollIndicator={false}
        onMomentumScrollEnd={(e) => setAt(Math.round(e.nativeEvent.contentOffset.x / Math.max(1, e.nativeEvent.layoutMeasurement.width)))}
      >
        {images.map((src, i) => (
          <View key={i} style={{ width: 350, paddingRight: 10 }}>
            <Picture src={src} aspect={4 / 3} />
          </View>
        ))}
      </ScrollView>
      <View className="flex-row gap-2">
        <Text className="flex-1 text-[13px] text-np-text-muted">{caption}</Text>
        <Text weight="bold" className="text-[13px] text-np-text-muted">{`${at + 1} / ${images.length}`}</Text>
      </View>
    </View>
  );
}

function VideoBlock({ block }: { block: Block }) {
  const t = useT();
  const { c } = useTheme();
  const { online } = useNetwork();
  return (
    <View className="gap-2.5">
      {block.video_file ? (
        <VideoPlayer src={block.video_file} poster={block.poster} />
      ) : block.embed_url ? (
        online ? (
          <YouTubePlayer embedUrl={String(block.embed_url)} title={block.caption} />
        ) : (
          <View className="flex-row items-center gap-2 rounded-2xl bg-np-surface-2 p-4">
            <Icon name="wifi-off" size={18} color={c.textMuted} />
            <Text className="flex-1 text-sm text-np-text-muted">{t('Connect to the internet to watch this video.')}</Text>
          </View>
        )
      ) : block.poster ? (
        <Picture src={block.poster} aspect={16 / 9} />
      ) : null}
      {block.caption || block.duration ? (
        <View className="flex-row gap-2">
          <Text className="flex-1 text-[13px] text-np-text-muted">{block.caption}</Text>
          {block.duration ? <Text weight="bold" className="text-[13px] text-np-text-muted">{block.duration}</Text> : null}
        </View>
      ) : null}
    </View>
  );
}

function FileBlock({ block }: { block: Block }) {
  const { c } = useTheme();
  const uri = useMediaUri(block.file);
  return (
    <Pressable
      disabled={!uri}
      onPress={() => uri && WebBrowser.openBrowserAsync(uri)}
      accessibilityRole="link"
      className="flex-row items-center gap-3 rounded-2xl border border-np-border bg-np-surface p-4"
    >
      <View className="h-11 w-11 items-center justify-center rounded-xl bg-np-primary-soft">
        <Icon name="file-text" size={22} color={c.primaryText} />
      </View>
      <View className="flex-1 gap-0.5">
        <Text weight="bold" className="text-[15px]">{block.title || block.file_name}</Text>
        <Text className="text-xs text-np-text-muted">{'PDF' + (block.file_size ? ' · ' + fileSize(block.file_size) : '')}</Text>
      </View>
      <Icon name={uri ? 'download' : 'cloud-off'} size={20} color={c.primaryText} />
    </Pressable>
  );
}

/** A practice question inside the lesson; not graded. */
function QuickCheck({ block }: { block: Block }) {
  const t = useT();
  const [picked, setPicked] = useState<number | null>(null);
  const correct = Number(block.correct);
  return (
    <View className="gap-2.5 rounded-2xl border border-np-border bg-np-surface p-4">
      <Text weight="extra" className="text-[13px] uppercase tracking-wider text-np-primary-text">{t('Quick check')}</Text>
      <Text weight="extra" className="text-[18px] leading-[26px]">{block.question}</Text>
      {(block.options ?? []).map((option: string, i: number) => (
        <OptionButton
          key={i}
          letter={'ABCD'[i]}
          label={option}
          state={picked === null ? 'idle' : i === correct ? 'correct' : picked === i ? 'wrong' : 'muted'}
          onPress={() => picked === null && setPicked(i)}
        />
      ))}
      {picked !== null ? (
        <View className="gap-2" accessibilityLiveRegion="polite">
          <Text className="text-[15px] leading-[22px] text-np-text-muted">
            <Text weight="extra" className={picked === correct ? 'text-np-success' : 'text-np-danger'}>
              {picked === correct ? t('Correct!') : t('Not quite.')}
            </Text>{' '}
            {block.explanation}
          </Text>
          {picked !== correct ? (
            <Pressable onPress={() => setPicked(null)} className="self-start rounded-full bg-np-surface-2 px-4 py-2">
              <Text weight="bold" className="text-sm">{t('Try again')}</Text>
            </Pressable>
          ) : null}
        </View>
      ) : null}
    </View>
  );
}

export function OptionButton({ letter, label, state, onPress, disabled }: { letter?: string; label: string; state: 'idle' | 'selected' | 'correct' | 'wrong' | 'muted'; onPress: () => void; disabled?: boolean }) {
  const { c } = useTheme();
  const box = {
    idle: 'border-np-border bg-np-surface',
    selected: 'border-np-primary bg-np-primary-soft',
    correct: 'border-np-success bg-np-success-soft',
    wrong: 'border-np-danger bg-np-danger-soft',
    muted: 'border-np-border bg-np-surface opacity-60',
  }[state];
  return (
    <Pressable
      onPress={onPress}
      disabled={disabled}
      accessibilityRole="button"
      accessibilityState={{ selected: state === 'selected' || state === 'correct' }}
      className={`min-h-[56px] flex-row items-center gap-3 rounded-2xl border-2 px-3 py-2 ${box}`}
    >
      {letter ? (
        <View className="h-8 w-8 items-center justify-center rounded-full bg-np-surface-2">
          <Text weight="extra" className="text-sm text-np-text-muted">{letter}</Text>
        </View>
      ) : null}
      <Text weight="bold" className="flex-1 text-[16px] leading-[23px]">{label}</Text>
      {state === 'correct' ? <Icon name="check-circle" size={20} color={c.success} /> : state === 'wrong' ? <Icon name="x" size={20} color={c.danger} /> : null}
    </Pressable>
  );
}
