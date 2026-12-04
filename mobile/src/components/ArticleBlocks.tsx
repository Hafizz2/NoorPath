import * as WebBrowser from 'expo-web-browser';
import { Fragment, useRef, useState } from 'react';
import { Animated, Pressable, ScrollView, View } from 'react-native';

import { useAppSize } from '@/lib/layout';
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
        // Continues the navy header above it, edge to edge (web: margin -22px; radius 0 0 28 28).
        <View className="gap-2.5 overflow-hidden bg-np-hero" style={{ marginHorizontal: -22, marginTop: -22, paddingHorizontal: 22, paddingTop: 120, paddingBottom: 26, borderBottomLeftRadius: 28, borderBottomRightRadius: 28 }}>
          <View className="absolute inset-0" style={{ opacity: 0.35 }}>
            <Picture src={block.image || cover} height={420} rounded={0} />
          </View>
          {block.eyebrow ? <Text weight="extra" className="text-[13px] uppercase tracking-[1px] text-np-hero-accent">{block.eyebrow}</Text> : null}
          <Text weight="display" className="text-np-on-hero" style={{ fontSize: 32, lineHeight: 36 }}>{block.title}</Text>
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
      return <Text weight="display" accessibilityRole="header" style={{ fontSize: 25, lineHeight: 29 }}>{block.text}</Text>;

    case 'quote':
      return (
        <View className="gap-2.5">
          <Text weight="display" className="text-np-accent" style={{ fontSize: 56, lineHeight: 40 }}>“</Text>
          <Text weight="display" style={{ fontSize: 22, lineHeight: 31 }}>{block.text}</Text>
          {block.citation ? <Text weight="bold" className="text-[13px] text-np-primary-text">{block.citation}</Text> : null}
        </View>
      );

    case 'video':
      return <VideoBlock block={block} />;

    case 'step':
      return (
        <View className="gap-2.5">
          <View className="flex-row items-baseline gap-3">
            <Text weight="display" className="min-w-[30px] text-np-accent" style={{ fontSize: 34, lineHeight: 36 }}>{block.number}</Text>
            <Text weight="display" className="flex-1" style={{ fontSize: 20, lineHeight: 25 }}>{block.title}</Text>
            {block.badge ? <Text weight="extra" className="text-xs tracking-[0.5px] text-np-primary-text">{block.badge}</Text> : null}
          </View>
          <Rich text={block.text} />
          {block.image ? <Picture src={block.image} alt={block.title} aspect={4 / 3} fit="contain" /> : null}
        </View>
      );

    case 'divider':
      return <View className="h-px bg-np-surface-2" />;

    case 'image':
      return (
        <View className="gap-2.5">
          <Picture src={block.url} alt={block.alt || block.caption} aspect={4 / 3} fit="contain" />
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
          <Text className="text-right text-np-primary-text" style={{ fontSize: 27, lineHeight: 51, writingDirection: 'rtl' }}>{block.arabic}</Text>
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
          {block.title ? <Text weight="display" style={{ fontSize: 20, lineHeight: 25 }}>{block.title}</Text> : null}
          <View className="flex-row items-center gap-1.5">
            <Icon name="rotate-ccw" size={14} color={c.textMuted} />
            <Text className="text-[13px] text-np-text-muted">{t('Tap a card to flip it')}</Text>
          </View>
          <ScrollView horizontal showsHorizontalScrollIndicator={false} style={{ marginHorizontal: -22 }} contentContainerStyle={{ gap: 12, paddingHorizontal: 22, paddingVertical: 4 }}>
            {(block.cards ?? []).map((card: { front: string; back: string }, i: number) => (
              <FlipCard key={i} front={card.front} back={card.back} />
            ))}
          </ScrollView>
        </View>
      );

    case 'accordion':
      return (
        <View className="gap-2">
          {block.title ? <Text weight="display" style={{ fontSize: 20, lineHeight: 25, marginBottom: 2 }}>{block.title}</Text> : null}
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
    <View className="border border-np-border bg-np-surface" style={{ borderRadius: 14 }}>
      <Pressable onPress={() => setOpen(!open)} accessibilityRole="button" accessibilityState={{ expanded: open }} className="flex-row items-center justify-between gap-2.5 px-4 py-3.5">
        <Text weight="bold" className="flex-1 text-[16px]">{title}</Text>
        <View style={{ transform: [{ rotate: open ? '180deg' : '0deg' }] }}>
          <Icon name="chevron-down" size={18} color={c.textMuted} />
        </View>
      </Pressable>
      {open ? (
        <View className="px-4 pb-4">
          <Rich text={text} className="text-[16px] leading-[26px]" />
        </View>
      ) : null}
    </View>
  );
}

function FlipCard({ front, back }: { front: string; back: string }) {
  // Navy front, white back with a gold border (web: .noor-flip), turning over on tap.
  const [flipped, setFlipped] = useState(false);
  const { width } = useAppSize();
  const turn = useRef(new Animated.Value(0)).current;
  const flip = () => {
    Animated.timing(turn, { toValue: flipped ? 0 : 1, duration: 450, useNativeDriver: true }).start();
    setFlipped(!flipped);
  };
  const face = (side: 'front' | 'back') => {
    const text = side === 'front' ? front : back;
    const rotateY = turn.interpolate({ inputRange: [0, 1], outputRange: side === 'front' ? ['0deg', '180deg'] : ['180deg', '360deg'] });
    return (
      <Animated.View
        className={`absolute inset-0 items-center justify-center ${side === 'front' ? 'bg-np-hero' : 'border-2 border-np-accent bg-np-surface'}`}
        style={{ borderRadius: 18, padding: 18, backfaceVisibility: 'hidden', transform: [{ perspective: 900 }, { rotateY }] }}
      >
        <Text
          weight={side === 'front' ? 'bold' : 'regular'}
          className={`text-center ${side === 'front' ? 'text-np-on-hero' : 'text-np-text'}`}
          style={isArabic(text) ? { fontSize: 27, lineHeight: 51, writingDirection: 'rtl' } : { fontSize: side === 'front' ? 20 : 17, lineHeight: side === 'front' ? 27 : 23 }}
        >
          {text}
        </Text>
      </Animated.View>
    );
  };
  return (
    <Pressable onPress={flip} accessibilityRole="button" accessibilityState={{ selected: flipped }} accessibilityLabel={flipped ? back : front} style={{ width: width * 0.76, height: 168 }}>
      {face('front')}
      {face('back')}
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

/**
 * A choice row (web: .noor-option): letter square, text, round mark. Chosen:
 * 2 px navy border and tint; checked: green / red.
 */
export function OptionButton({
  letter,
  label,
  state,
  onPress,
  disabled,
}: {
  letter?: string;
  label: string;
  state: 'idle' | 'selected' | 'correct' | 'wrong' | 'muted';
  onPress: () => void;
  disabled?: boolean;
}) {
  const { c, isDark } = useTheme();
  const tone = {
    idle: { border: c.border, bg: c.surface, fill: c.surface2, ink: c.textMuted, width: 1 },
    selected: { border: c.primary, bg: c.primarySoft, fill: c.primary, ink: c.onPrimary, width: 2 },
    correct: { border: c.success, bg: c.successSoft, fill: c.success, ink: '#FFFFFF', width: 2 },
    wrong: { border: c.danger, bg: c.dangerSoft, fill: c.danger, ink: '#FFFFFF', width: 2 },
    muted: { border: c.border, bg: c.surface, fill: c.surface2, ink: c.textMuted, width: 1 },
  }[state];
  const mark = state === 'correct' ? 'check' : state === 'wrong' ? 'x' : state === 'selected' ? 'check' : null;
  return (
    <Pressable
      onPress={onPress}
      disabled={disabled}
      accessibilityRole="button"
      accessibilityState={{ selected: state === 'selected' || state === 'correct' }}
      style={{
        minHeight: 62,
        flexDirection: 'row',
        alignItems: 'center',
        gap: 12,
        paddingVertical: 12 - (tone.width - 1),
        paddingHorizontal: 14 - (tone.width - 1),
        borderRadius: 12,
        borderWidth: tone.width,
        borderColor: tone.border,
        backgroundColor: tone.bg,
        opacity: state === 'muted' ? 0.6 : 1,
        ...(isDark ? {} : { shadowColor: '#0B2526', shadowOpacity: 0.07, shadowRadius: 9, shadowOffset: { width: 0, height: 6 }, elevation: 2 }),
      }}
    >
      {letter ? (
        <View style={{ width: 32, height: 32, borderRadius: 8, backgroundColor: tone.fill, alignItems: 'center', justifyContent: 'center' }}>
          <Text weight="extra" style={{ fontSize: 14, color: tone.ink }}>{letter}</Text>
        </View>
      ) : null}
      <Text weight="bold" className="flex-1 text-[16px] leading-[22px]">{label}</Text>
      <View style={{ width: 24, height: 24, borderRadius: 12, alignItems: 'center', justifyContent: 'center', backgroundColor: mark ? tone.fill : 'transparent' }}>
        {mark ? <Icon name={mark} size={14} color={tone.ink} /> : null}
      </View>
    </Pressable>
  );
}
