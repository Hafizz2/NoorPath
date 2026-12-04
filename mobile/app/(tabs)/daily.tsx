import { router } from 'expo-router';
import { useEffect, useMemo, useRef, useState } from 'react';
import { Alert, Pressable, RefreshControl, ScrollView, TextInput, View, type ScrollViewInstance } from 'react-native';

import { Icon } from '@/components/Icon';
import { Display, Eyebrow, HERO_OVERLAP, HeroChip, HeroPanel, NAV_SPACE, NoorCard, PrimaryButton, Ring } from '@/components/noor';
import { Text } from '@/components/ui';
import { localeStore, useT } from '@/i18n';
import { createHabit, deleteHabit, setTask } from '@/learner/actions';
import { addDays, today } from '@/learner/day';
import { currentStreak, getHabits, getLogs, statsStore } from '@/learner/local';
import { tasksFor, type Task } from '@/learner/selectors';
import { useKeyboardAware } from '@/lib/keyboard';
import { useSyncRefresh } from '@/sync/engine';
import { useData } from '@/lib/useData';
import { fonts } from '@/theme/tokens';
import { useTheme } from '@/theme/theme';

const MAX_HABITS = 10;

/** Daily tasks — the web's pages/checklist: ring, week strip, five prayers, habits. Only today can be ticked. */
export default function Daily() {
  const t = useT();
  const scrollRef = useRef<ScrollViewInstance>(null);
  const keyboard = useKeyboardAware(scrollRef);
  const refresh = useSyncRefresh();
  const { c } = useTheme();
  const locale = localeStore.use();
  const stats = statsStore.use();
  const todayStr = today();
  const [day, setDay] = useState(todayStr);
  const isToday = day === todayStr;
  const loaded = useData(() => tasksFor(day), [day]);
  // A tap shows at once and stays as the learner set it while it is being
  // saved; only after the last save for that task do we go back to the database.
  const [ticked, setTicked] = useState<Record<string, boolean>>({});
  const saving = useRef<Record<string, number>>({});
  const loadedRef = useRef(loaded);
  loadedRef.current = loaded;
  const keyOf = (task: Task) => `${day}:${task.id}:${task.client_id ?? ''}`;
  useEffect(() => {
    if (!loaded) return;
    setTicked((prev) => {
      const next = { ...prev };
      for (const task of loaded) {
        const key = keyOf(task);
        if (!saving.current[key] && next[key] === task.done) delete next[key];
      }
      return next;
    });
  }, [loaded]); // eslint-disable-line react-hooks/exhaustive-deps
  const tasks = loaded?.map((task) => (keyOf(task) in ticked ? { ...task, done: ticked[keyOf(task)] } : task));
  const habits = useData(getHabits);

  // Monday → Sunday of this week, and the days with at least one tick.
  const week = useMemo(() => {
    const weekday = (new Date(todayStr + 'T12:00:00Z').getUTCDay() + 6) % 7; // 0 = Monday
    return Array.from({ length: 7 }, (_, i) => addDays(todayStr, i - weekday));
  }, [todayStr]);
  const activeDates = useData(async () => new Set((await getLogs(week[0])).map((l) => l.date)), [week[0]]);

  const [adding, setAdding] = useState(false);
  const [title, setTitle] = useState('');

  const prayers = (tasks ?? []).filter((i) => i.type === 'prayer');
  const others = (tasks ?? []).filter((i) => i.type !== 'prayer');
  const doneCount = (tasks ?? []).filter((i) => i.done).length;
  const totalCount = tasks?.length ?? 0;
  const prayed = prayers.filter((i) => i.done).length;

  const intl = locale === 'am' ? 'am-ET' : 'en-GB';
  const formatDate = (d: string) => new Intl.DateTimeFormat(intl, { weekday: 'long', day: 'numeric', month: 'long', timeZone: 'UTC' }).format(new Date(d + 'T12:00:00Z'));
  const dayLetter = (d: string) => new Intl.DateTimeFormat(intl, { weekday: 'narrow', timeZone: 'UTC' }).format(new Date(d + 'T12:00:00Z'));

  const toggle = (task: Task) => {
    if (!isToday) return;
    const key = keyOf(task);
    const done = !task.done; // tapping a ticked task again is the undo
    setTicked((prev) => ({ ...prev, [key]: done }));
    saving.current[key] = (saving.current[key] ?? 0) + 1;
    setTask(task, day, done)
      .catch(() => setTicked((prev) => {
        const next = { ...prev };
        delete next[key];
        return next;
      }))
      .finally(() => {
        saving.current[key] -= 1;
        // Saved: once the screen has read the saved value, the database is the truth again.
        if (!saving.current[key] && loadedRef.current?.some((x) => keyOf(x) === key && x.done === done)) {
          setTicked((prev) => {
            if (prev[key] !== done) return prev;
            const next = { ...prev };
            delete next[key];
            return next;
          });
        }
      });
  };

  const removeHabit = (task: Task) =>
    Alert.alert(t('Delete this task?'), t('":task" will be removed from your daily list. Days you already ticked keep their points.', { task: task.title }), [
      { text: t('Cancel'), style: 'cancel' },
      { text: t('Delete'), style: 'destructive', onPress: () => deleteHabit(task) },
    ]);

  const add = async () => {
    if (!title.trim()) return;
    if ((habits?.length ?? 0) >= MAX_HABITS) return Alert.alert(t('You can have up to :count of your own habits.', { count: MAX_HABITS }));
    await createHabit(title);
    setTitle('');
    setAdding(false);
  };

  const headline =
    doneCount === totalCount && totalCount > 0
      ? isToday
        ? t('All done today — MashaAllah!')
        : t('All done that day — MashaAllah!')
      : isToday
        ? t(':count tasks left today', { count: totalCount - doneCount })
        : t(':count tasks not done that day', { count: totalCount - doneCount });

  return (
    <ScrollView
      ref={scrollRef}
      onScroll={keyboard.onScroll}
      scrollEventThrottle={16}
      className="flex-1 bg-np-bg"
      contentContainerStyle={{ paddingBottom: NAV_SPACE + keyboard.bottomInset }}
      keyboardShouldPersistTaps="handled"
      refreshControl={<RefreshControl {...refresh} colors={[c.primary]} />}
    >
      <HeroPanel>
        <View className="flex-row items-start gap-3">
          <View className="min-w-0 flex-1 gap-0.5">
            <Eyebrow onHero>{isToday ? `${t('Today')} · ${formatDate(day)}` : formatDate(day)}</Eyebrow>
            <Display size={32} className="text-np-on-hero">{t('Daily tasks')}</Display>
          </View>
          <HeroChip icon="flame">{currentStreak(stats)}</HeroChip>
        </View>

        <View className="flex-row items-center gap-[18px]">
          <Ring size={92} stroke={8} value={totalCount ? doneCount / totalCount : 0} color={c.heroAccent} track="rgba(255,255,255,0.14)">
            <Display size={26} className="text-np-on-hero">{String(doneCount)}</Display>
            <Text weight="bold" className="text-[13px] text-white/70">{`/ ${totalCount}`}</Text>
          </Ring>
          <View className="min-w-0 flex-1 gap-1.5">
            <Display size={19} className="text-np-on-hero">{headline}</Display>
            <Text className="text-[14px] leading-[20px] text-white/70">{t('Small steps every day. Tick a task when you do it.')}</Text>
          </View>
        </View>

        <View className="flex-row justify-between rounded-2xl px-2.5 py-3" style={{ backgroundColor: 'rgba(255,255,255,0.08)' }}>
          {week.map((d) => {
            const future = d > todayStr;
            const selected = d === day;
            const isTodayCell = d === todayStr;
            const active = activeDates?.has(d);
            return (
              <Pressable key={d} disabled={future} onPress={() => setDay(d)} accessibilityRole="button" accessibilityState={{ selected, disabled: future }} accessibilityLabel={formatDate(d)} className="min-w-[34px] items-center gap-1.5">
                <Text weight="bold" className="text-[13px] text-white/70">{dayLetter(d)}</Text>
                <View
                  className="h-[30px] w-[30px] items-center justify-center rounded-full"
                  style={[
                    isTodayCell
                      ? { backgroundColor: c.heroAccent }
                      : future
                        ? { borderWidth: 1.5, borderStyle: 'dashed', borderColor: 'rgba(255,255,255,0.28)' }
                        : active
                          ? { backgroundColor: 'rgba(255,255,255,0.14)' }
                          : { borderWidth: 1.5, borderColor: 'rgba(255,255,255,0.2)' },
                    selected ? { borderWidth: 2, borderColor: c.heroAccent } : null,
                  ]}
                >
                  {isTodayCell ? (
                    <Text weight="extra" className="text-[13px] text-[#061B1C]">{String(Number(d.slice(8)))}</Text>
                  ) : !future && active ? (
                    <Icon name="check" size={14} color={c.heroAccent} />
                  ) : null}
                </View>
              </Pressable>
            );
          })}
        </View>
      </HeroPanel>

      <View className="gap-[18px] px-5" style={{ marginTop: -HERO_OVERLAP }}>
        {!isToday ? (
          <NoorCard onPress={() => setDay(todayStr)} radius={999} style={{ alignSelf: 'flex-start', height: 36, paddingHorizontal: 14, flexDirection: 'row', alignItems: 'center', gap: 6 }}>
            <Icon name="chevron-left" size={14} color={c.primaryText} />
            <Text weight="bold" className="text-[13px] text-np-primary-text">{t('Back to today')}</Text>
          </NoorCard>
        ) : null}

        {prayers.length ? (
          <NoorCard style={{ padding: 16 }}>
            <View className="flex-row items-baseline justify-between gap-2 border-b border-np-border pb-2">
              <Display size={20}>{t('Five daily prayers')}</Display>
              <Text weight="bold" className="text-[13px] text-np-text-muted">{t(':count / 5 prayed', { count: prayed })}</Text>
            </View>
            <View className="flex-row gap-1.5 pt-3">
              {prayers.map((item) => (
                <Pressable
                  key={item.id}
                  onPress={() => toggle(item)}
                  disabled={!isToday}
                  accessibilityRole="checkbox"
                  accessibilityState={{ checked: item.done, disabled: !isToday }}
                  accessibilityLabel={item.title}
                  className="flex-1 items-center justify-center gap-2 rounded-[14px] border px-0.5 py-2.5"
                  style={{ minHeight: 88, backgroundColor: item.done ? c.primarySoft : c.surface2, borderColor: item.done ? c.primary : c.border }}
                >
                  <View className="h-7 w-7 items-center justify-center rounded-full" style={{ borderWidth: 2, borderColor: item.done ? c.primary : c.borderStrong, backgroundColor: item.done ? c.primary : 'transparent' }}>
                    {item.done ? <Icon name="check" size={14} color={c.onPrimary} /> : null}
                  </View>
                  <Text weight="bold" numberOfLines={2} className="text-center text-[12.5px] leading-[15px]">{item.title}</Text>
                </Pressable>
              ))}
            </View>
          </NoorCard>
        ) : null}

        <NoorCard style={{ padding: 16 }}>
          <View className="border-b border-np-border pb-2">
            <Display size={20}>{t('Daily habits')}</Display>
          </View>
          {others.map((item, i) => (
            <View key={`${item.id}`} className="flex-row items-center gap-2" style={i < others.length - 1 ? { borderBottomWidth: 1, borderBottomColor: c.border } : undefined}>
              <Pressable
                onPress={() => toggle(item)}
                disabled={!isToday}
                accessibilityRole="checkbox"
                accessibilityState={{ checked: item.done, disabled: !isToday }}
                className="min-h-[56px] min-w-0 flex-1 flex-row items-center gap-3.5 py-2"
              >
                <View className="h-[26px] w-[26px] items-center justify-center rounded-lg" style={{ borderWidth: 2, borderColor: item.done ? c.primary : c.borderStrong, backgroundColor: item.done ? c.primary : 'transparent' }}>
                  {item.done ? <Icon name="check" size={14} color={c.onPrimary} /> : null}
                </View>
                <View className="min-w-0 flex-1 gap-0.5">
                  <Text weight="bold" className="text-[15px]">{item.title}</Text>
                  {item.description ? <Text className="text-[13px] text-np-text-muted">{item.description}</Text> : null}
                </View>
              </Pressable>
              {item.read_url ? (
                <Pressable
                  onPress={() => {
                    const [, kind, key] = item.read_url!.split('/');
                    router.push(kind === 'guides' ? `/guide/${key}` : `/lesson/${key}`);
                  }}
                  accessibilityRole="link"
                  accessibilityLabel={t('Read about :task', { task: item.title })}
                  className="h-9 flex-row items-center gap-1.5 rounded-full bg-np-accent-soft px-3"
                >
                  <Icon name="book-open" size={15} color={c.accentText} />
                  <Text weight="extra" className="text-[13px] text-np-accent-text">{t('Read')}</Text>
                </Pressable>
              ) : null}
              {item.is_custom ? (
                <Pressable
                  onPress={() => removeHabit(item)}
                  accessibilityRole="button"
                  accessibilityLabel={t('Delete :task', { task: item.title })}
                  hitSlop={6}
                  className="h-10 w-10 items-center justify-center rounded-xl bg-np-danger-soft"
                >
                  <Icon name="trash" size={17} color={c.danger} />
                </Pressable>
              ) : null}
            </View>
          ))}
        </NoorCard>

        {isToday && !adding ? (
          <Pressable onPress={() => setAdding(true)} accessibilityRole="button" className="h-14 flex-row items-center justify-center gap-2 rounded-2xl" style={{ borderWidth: 2, borderStyle: 'dashed', borderColor: c.border }}>
            <Icon name="plus" size={18} color={c.primaryText} />
            <Text weight="bold" className="text-[15px] text-np-primary-text">{t('Add your own task')}</Text>
          </Pressable>
        ) : null}
        {isToday && adding ? (
          <NoorCard style={{ padding: 10, flexDirection: 'row', gap: 8 }}>
            <TextInput
              value={title}
              onChangeText={setTitle}
              autoFocus
              onSubmitEditing={add}
              maxLength={255}
              placeholder={t('e.g. Call my mother')}
              placeholderTextColor={c.textFaint}
              className="h-10 min-w-0 flex-1 px-1.5 text-[15px] text-np-text"
              style={{ fontFamily: locale === 'am' ? fonts.ethiopic : fonts.body }}
            />
            <PrimaryButton title={t('Add')} height={40} onPress={add} disabled={!title.trim()} />
          </NoorCard>
        ) : null}
      </View>
    </ScrollView>
  );
}
