import { router } from 'expo-router';
import { useEffect, useMemo, useRef, useState } from 'react';
import { Alert, Animated, Easing, Pressable, ScrollView, useWindowDimensions, View, type ScrollViewInstance } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import Svg, { Path } from 'react-native-svg';

import type { PathData } from '@/content/types';
import { localeStore, useT } from '@/i18n';
import type { ProgressRow } from '@/learner/local';
import { useTheme } from '@/theme/theme';

import { Icon } from './Icon';
import { Display, Eyebrow, HeroButton, HeroPanel, NAV_SPACE, PrimaryButton, Ring, useCardShadow } from './noor';
import { Text } from './ui';

/**
 * The journey map — a port of the web's journeyMap() (pages/path-show):
 * lessons climb a winding road from the first (bottom) to the trophy (top),
 * finished ones navy with stars, the next one gold and pulsing, chapter
 * ribbons where each chapter begins, and a "You stopped here" bar.
 */
type NodeState = 'completed' | 'current' | 'locked';
type MapNode = { id: number; title: string; state: NodeState; nodeType: string; stars: number; x: number; y: number };

const LABEL_WIDTH = 150;
const GAP = 130;
const CHAPTER_GAP = 210;
const TROPHY_Y = 170;
const TOP_NODE_Y = TROPHY_Y + 220;

/** Lines a lesson name needs in its 150 px label (13 px bold); Ge'ez letters are wider. */
function labelLines(title: string): number {
  const available = LABEL_WIDTH - 18;
  let lines = 1;
  let width = 0;
  for (const word of String(title || '').split(/\s+/).filter(Boolean)) {
    const w = [...(word + ' ')].reduce((sum, ch) => sum + (/[ሀ-᎟]/.test(ch) ? 12 : 7.3), 0);
    if (width > 0 && width + w > available) {
      lines++;
      width = 0;
    }
    width += w;
    while (width > available) {
      lines++;
      width -= available;
    }
  }
  return lines;
}

function labelBottom(state: NodeState, title: string) {
  if (state === 'current') return 100;
  return (state === 'completed' ? 82 : 66) + labelLines(title) * 16.25 + 10;
}

function bezier(points: { x: number; y: number }[]) {
  return points
    .map((p, i) => {
      if (i === 0) return `M ${p.x} ${p.y}`;
      const prev = points[i - 1];
      const midY = (prev.y + p.y) / 2;
      return `C ${prev.x} ${midY}, ${p.x} ${midY}, ${p.x} ${p.y}`;
    })
    .join(' ');
}

export function JourneyMap({
  path,
  progress,
  gems,
  initial,
  back,
}: {
  path: PathData;
  progress: Map<number, ProgressRow>;
  gems: number;
  initial: string;
  /** Show a back button (opened from a list) instead of none (the Journey tab). */
  back?: boolean;
}) {
  const t = useT();
  const locale = localeStore.use();
  const { c } = useTheme();
  const shadow = useCardShadow();
  const insets = useSafeAreaInsets();
  const { width: screenWidth, height: screenHeight } = useWindowDimensions();
  const trackWidth = Math.max(280, Math.min(480, screenWidth) - 32);
  const scroller = useRef<ScrollViewInstance>(null);
  const [heroHeight, setHeroHeight] = useState(0);
  const [compact, setCompact] = useState(false);

  const map = useMemo(() => {
    const flat = path.levels.flatMap((level, li) => level.lessons.map((lesson) => ({ ...lesson, levelIndex: li })));
    let foundCurrent = false;
    const states: NodeState[] = flat.map((l) => {
      if (progress.get(l.id)?.completed_at) return 'completed';
      if (!foundCurrent) {
        foundCurrent = true;
        return 'current';
      }
      return 'locked';
    });
    const total = flat.length;
    const ribbonOffset = flat.map((l, i) => Math.max(136, labelBottom(states[i], l.title) + 14));
    const ys = new Array<number>(total);
    if (total) ys[total - 1] = TOP_NODE_Y;
    for (let i = total - 2; i >= 0; i--) {
      const step = flat[i].levelIndex !== flat[i + 1].levelIndex ? Math.max(CHAPTER_GAP, ribbonOffset[i + 1] + 74) : Math.max(GAP, labelBottom(states[i + 1], flat[i + 1].title) + 26);
      ys[i] = ys[i + 1] + step;
    }
    const totalHeight = total ? ys[0] + ribbonOffset[0] + 164 : 600;

    const nodes: MapNode[] = flat.map((l, i) => {
      const score = progress.get(l.id)?.quiz_score_percent ?? 0;
      const completed = states[i] === 'completed';
      const stars = score >= 90 ? 3 : score >= 75 ? 2 : score > 0 ? 1 : completed ? 1 : 0;
      return { id: l.id, title: l.title, state: states[i], nodeType: l.node_type || 'lesson', stars, x: 50 + 34 * Math.sin(i * 0.95), y: ys[i] };
    });

    const trophyX = nodes.length ? nodes[nodes.length - 1].x : 50;
    const chapters = path.levels.map((level, li) => {
      const firstIndex = flat.findIndex((l) => l.id === level.lessons[0]?.id);
      const start = nodes[firstIndex];
      return {
        id: level.id,
        number: li + 1,
        title: level.title,
        completed: level.lessons.filter((l) => progress.get(l.id)?.completed_at).length,
        total: level.lessons.length,
        x: start ? start.x : 50,
        y: start ? start.y + ribbonOffset[firstIndex] : TOP_NODE_Y,
      };
    });

    const pts = nodes.map((n) => ({ x: (n.x / 100) * trackWidth, y: n.y + 32 }));
    pts.push({ x: (trophyX / 100) * trackWidth, y: TROPHY_Y + 100 });
    const doneCount = nodes.filter((n) => n.state === 'completed').length;
    return {
      nodes,
      chapters,
      totalHeight,
      trophyX,
      road: bezier(pts),
      trail: doneCount > 1 ? bezier(pts.slice(0, doneCount)) : '',
      done: doneCount,
      total,
      percent: total ? Math.round((doneCount / total) * 100) : 0,
    };
  }, [path, progress, trackWidth, locale]); // eslint-disable-line react-hooks/exhaustive-deps

  const current = map.nodes.find((n) => n.state === 'current') ?? null;
  const px = (xPercent: number) => (xPercent / 100) * trackWidth;
  const clamp = (xPercent: number, width: number) => Math.max(8, Math.min(px(xPercent) - width / 2, trackWidth - width - 8));
  const ribbonWidth = Math.min(250, trackWidth - 16);

  // Open the map at the lesson to continue with (centred), like the web.
  useEffect(() => {
    if (!heroHeight) return;
    const y = current ? heroHeight + 24 + current.y + 57 - screenHeight / 2 : 0;
    const timer = setTimeout(() => scroller.current?.scrollTo({ y: Math.max(0, y), animated: false }), 50);
    return () => clearTimeout(timer);
  }, [heroHeight, current?.id]); // eslint-disable-line react-hooks/exhaustive-deps

  const bar = current
    ? { eyebrow: t('You stopped here'), title: current.title, action: t('Resume'), go: () => router.push(`/lesson/${current.id}`) }
    : map.nodes.length
      ? path.next_path
        ? { eyebrow: t('Journey complete — MashaAllah!'), title: path.next_path.title, action: t('Start next journey'), go: () => router.push(`/path/${path.next_path!.id}`) }
        : { eyebrow: t('Journey complete — MashaAllah!'), title: t("You've finished every journey so far."), action: t('Home'), go: () => router.push('/(tabs)') }
      : null;

  const savedNote = () => Alert.alert(t('Saved on this phone'), t('This journey is on your phone: it works without internet.'));

  return (
    <View className="flex-1 bg-np-bg">
      <ScrollView
        ref={scroller}
        scrollEventThrottle={60}
        onScroll={(e) => setCompact(heroHeight > 0 && e.nativeEvent.contentOffset.y > heroHeight - 70)}
        contentContainerStyle={{ paddingBottom: back ? 110 : NAV_SPACE + 80 }}
      >
        <View onLayout={(e) => setHeroHeight(e.nativeEvent.layout.height)}>
          <HeroPanel variant="flat" bleed={16}>
            <View className="flex-row items-center gap-2.5">
              {back ? <HeroButton icon="chevron-left" label={t('Back')} onPress={() => (router.canGoBack() ? router.back() : router.replace('/(tabs)'))} /> : null}
              <View className="flex-1">
                <Eyebrow onHero>{t('Your journey')}</Eyebrow>
              </View>
              <HeroButton icon="check-circle" iconSize={20} color={c.heroAccent} label={t('Saved on this phone')} onPress={savedNote} />
              <HeroButton icon="search" iconSize={20} label={t('Ask Rihla')} onPress={() => router.push('/chat')} />
            </View>
            <View className="flex-row items-center gap-4">
              <View className="min-w-0 flex-1 gap-1">
                <Display size={30} className="text-np-on-hero">{path.title}</Display>
                <Text className="text-[14px] text-white/70">{t(':count chapters', { count: path.levels.length })}</Text>
              </View>
              <Ring size={76} stroke={7} value={map.percent / 100} color={c.heroAccent} track="rgba(255,255,255,0.14)">
                <Display size={19} className="text-np-on-hero">{`${map.percent}%`}</Display>
              </Ring>
            </View>
            <View className="flex-row rounded-2xl py-3" style={{ backgroundColor: 'rgba(255,255,255,0.08)' }}>
              {[
                [map.done, t('Completed')],
                [Math.max(0, map.total - map.done), t('Remaining')],
                [gems, t('Gems')],
              ].map(([value, label], i) => (
                <View key={String(label)} className="flex-1 px-2.5" style={i ? { borderLeftWidth: 1, borderLeftColor: 'rgba(255,255,255,0.12)' } : undefined}>
                  <Display size={20} className="text-np-on-hero">{String(value)}</Display>
                  <Text className="text-[13px] text-white/70">{label}</Text>
                </View>
              ))}
            </View>
          </HeroPanel>
        </View>

        <View style={{ marginTop: 24, marginHorizontal: 16, width: trackWidth, height: map.totalHeight }}>
          <Svg width={trackWidth} height={map.totalHeight} style={{ position: 'absolute', left: 0, top: 0 }}>
            <Path d={map.road} fill="none" stroke={c.textFaint} strokeWidth={3} strokeLinecap="round" strokeDasharray="0.1 10" />
            {map.trail ? <Path d={map.trail} fill="none" stroke={c.primary} strokeWidth={3} strokeLinecap="round" /> : null}
          </Svg>

          {/* Trophy at the very top */}
          <View className="absolute items-center justify-center border border-np-border bg-np-surface" style={[{ left: clamp(map.trophyX, 100), top: TROPHY_Y, width: 100, height: 100, borderRadius: 24 }, shadow]}>
            <Icon name="trophy" size={48} color={c.accent} />
          </View>
          <Text weight="bold" className="absolute text-center text-[13px] text-np-text-muted" style={{ left: clamp(map.trophyX, 160), top: TROPHY_Y + 108, width: 160 }}>
            {t('Journey complete')}
          </Text>

          {/* Chapter ribbons */}
          {map.chapters.map((ch) => (
            <View
              key={ch.id}
              className="absolute flex-row items-center gap-2.5 border border-np-border bg-np-surface"
              style={[{ left: Math.max(8, Math.min(px(ch.x) - ribbonWidth / 2, trackWidth - ribbonWidth - 8)), top: ch.y - 6, width: ribbonWidth, height: 60, paddingLeft: 16, paddingRight: 10, borderRadius: 16 }, shadow]}
            >
              <View className="min-w-0 flex-1">
                <Text weight="extra" className="text-[12px] tracking-[0.5px] text-np-primary-text">{t('Chapter :number', { number: ch.number })}</Text>
                <Display size={15} numberOfLines={2}>{ch.title}</Display>
              </View>
              <Ring size={40} stroke={4} value={ch.total ? ch.completed / ch.total : 0} color={c.primary} track={c.surface2}>
                <Text weight="extra" className="text-[12px]">{`${ch.completed}/${ch.total}`}</Text>
              </Ring>
            </View>
          ))}

          {/* Lessons */}
          {map.nodes.map((node, i) => (
            <MapNodeView key={node.id} node={node} index={i} px={px} clamp={clamp} initial={initial} />
          ))}
        </View>
      </ScrollView>

      {/* Slim bar once the big header has scrolled away */}
      {compact ? (
        <View className="absolute left-0 right-0 top-0 flex-row items-center gap-3 bg-np-hero px-4 pb-3" style={{ paddingTop: insets.top + 10, borderBottomLeftRadius: 20, borderBottomRightRadius: 20, elevation: 8 }}>
          {back ? <HeroButton icon="chevron-left" iconSize={20} size={38} label={t('Back')} onPress={() => router.back()} /> : null}
          <View className="min-w-0 flex-1 gap-0.5">
            <Display size={17} numberOfLines={1} className="text-np-on-hero">{path.title}</Display>
            <View className="flex-row items-center gap-3">
              {[
                ['check-circle', map.done],
                ['clock', Math.max(0, map.total - map.done)],
                ['gem', gems],
              ].map(([icon, value]) => (
                <View key={String(icon)} className="flex-row items-center gap-1">
                  <Icon name={String(icon)} size={14} color="rgba(255,255,255,0.72)" />
                  <Text weight="bold" className="text-[13px] text-white/70">{String(value)}</Text>
                </View>
              ))}
            </View>
          </View>
          <Ring size={44} stroke={4} value={map.percent / 100} color={c.heroAccent} track="rgba(255,255,255,0.14)">
            <Text weight="extra" className="text-[12px] text-np-on-hero">{`${map.percent}%`}</Text>
          </Ring>
        </View>
      ) : null}

      {/* "You stopped here — Resume" */}
      {bar ? (
        <View className="absolute flex-row items-center gap-3 border border-np-border bg-np-surface" style={[{ left: 16, right: 16, bottom: insets.bottom + (back ? 18 : 102), paddingVertical: 10, paddingRight: 10, paddingLeft: 14, borderRadius: 16 }, shadow]}>
          <View className="min-w-0 flex-1 gap-0.5">
            <Text weight="bold" className="text-[12px] text-np-primary-text">{bar.eyebrow}</Text>
            <Text weight="extra" numberOfLines={1} className="text-[15px]">{bar.title}</Text>
          </View>
          <PrimaryButton title={bar.action} icon="play" height={44} onPress={bar.go} />
        </View>
      ) : null}
    </View>
  );
}

function MapNodeView({ node, index, px, clamp, initial }: { node: MapNode; index: number; px: (x: number) => number; clamp: (x: number, w: number) => number; initial: string }) {
  const t = useT();
  const { c } = useTheme();
  const open = () => router.push(`/lesson/${node.id}`);
  const label = (top: number, muted: boolean) => (
    <Text
      weight="bold"
      className={`absolute border border-np-border bg-np-surface text-center text-[13px] leading-[16px] ${muted ? 'text-np-text-muted' : 'text-np-text'}`}
      style={{ left: clamp(node.x, LABEL_WIDTH), top: node.y + top, width: LABEL_WIDTH, paddingHorizontal: 8, paddingVertical: 4, borderRadius: 10, overflow: 'hidden' }}
    >
      {node.title}
    </Text>
  );

  if (node.state === 'locked') {
    return (
      <>
        <Pressable
          onPress={open}
          accessibilityRole="button"
          accessibilityLabel={`${t('Level :number', { number: index + 1 })}, ${node.title}, ${t('not started yet')}`}
          className="absolute items-center justify-center bg-np-surface"
          style={{ left: clamp(node.x, 60), top: node.y, width: 60, height: 60, borderRadius: 30, borderWidth: 1.5, borderColor: c.borderStrong, shadowColor: c.bg }}
        >
          <Icon name={node.nodeType === 'chest' ? 'gift' : node.nodeType === 'boss' ? 'zap' : 'book-open'} size={22} color={node.nodeType === 'lesson' ? c.textFaint : c.accent} />
        </Pressable>
        {label(66, true)}
      </>
    );
  }

  if (node.state === 'completed') {
    return (
      <>
        <Pressable
          onPress={open}
          accessibilityRole="button"
          accessibilityLabel={`${t('Level :number', { number: index + 1 })}, ${node.title}, ${t(':count stars', { count: node.stars })}`}
          className="absolute items-center justify-center bg-np-primary"
          style={{ left: px(node.x) - 32, top: node.y, width: 64, height: 64, borderRadius: 32, borderWidth: 5, borderColor: c.bg }}
        >
          <Text weight="display" style={{ fontSize: 22 }} className="text-np-on-primary">{String(index + 1)}</Text>
          <View className="absolute items-center justify-center rounded-full bg-np-accent" style={{ right: -6, top: -6, width: 24, height: 24, borderWidth: 2, borderColor: c.bg }}>
            <Icon name="check" size={12} color="#0B1220" />
          </View>
        </Pressable>
        <View className="absolute flex-row items-center justify-center border border-np-border bg-np-surface" style={{ left: px(node.x) - 31, top: node.y + 54, width: 62, height: 22, borderRadius: 999, gap: 1, zIndex: 3 }}>
          {[0, 1, 2].map((s) => (
            <Icon key={s} name="star-filled" size={14} color={s < node.stars ? c.accent : c.borderStrong} />
          ))}
        </View>
        {label(82, false)}
      </>
    );
  }

  // current: the big gold circle with a pulsing ring and the learner's initial beside it
  const markerLeft = node.x > 50 ? px(node.x) - 43 - 26 : px(node.x) + 43 - 4;
  return (
    <>
      <PulseRing left={px(node.x) - 57} top={node.y} />
      <Pressable
        onPress={open}
        accessibilityRole="button"
        accessibilityLabel={t('Current level — start')}
        className="absolute items-center justify-center bg-np-accent"
        style={{ left: px(node.x) - 43, top: node.y + 14, width: 86, height: 86, borderRadius: 43, borderWidth: 6, borderColor: c.bg, shadowColor: '#C99A3E', shadowOpacity: 0.35, shadowRadius: 12, shadowOffset: { width: 0, height: 8 }, elevation: 8 }}
      >
        <Text weight="display" style={{ fontSize: 30 }} className="text-np-on-accent">{String(index + 1)}</Text>
      </Pressable>
      <View className="absolute items-center justify-center rounded-full bg-np-primary-soft" style={{ left: markerLeft, top: node.y + 43, width: 30, height: 30, borderWidth: 2, borderColor: c.accent }}>
        <Text weight="extra" className="text-[12px] text-np-primary-text">{initial}</Text>
      </View>
    </>
  );
}

/** The gold ring that keeps pulsing around the lesson to continue (web: .noor-pulse-ring). */
function PulseRing({ left, top }: { left: number; top: number }) {
  const { c } = useTheme();
  const anim = useRef(new Animated.Value(0)).current;
  useEffect(() => {
    const loop = Animated.loop(Animated.timing(anim, { toValue: 1, duration: 1800, easing: Easing.out(Easing.quad), useNativeDriver: true }));
    loop.start();
    return () => loop.stop();
  }, [anim]);
  return (
    <Animated.View
      pointerEvents="none"
      style={{
        position: 'absolute',
        left,
        top,
        width: 114,
        height: 114,
        borderRadius: 57,
        borderWidth: 3,
        borderColor: c.accent,
        opacity: anim.interpolate({ inputRange: [0, 1], outputRange: [0.8, 0] }),
        transform: [{ scale: anim.interpolate({ inputRange: [0, 1], outputRange: [0.85, 1.15] }) }],
      }}
    />
  );
}
