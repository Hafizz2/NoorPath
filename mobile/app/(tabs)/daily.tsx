import { router } from 'expo-router';
import { useState } from 'react';
import { Alert, Pressable, ScrollView, View } from 'react-native';

import { Icon } from '@/components/Icon';
import { Button, Field, Hero, ProgressBar, Screen, SyncChip, Text } from '@/components/ui';
import { localeStore, useT } from '@/i18n';
import { createHabit, setTask } from '@/learner/actions';
import { addDays, today } from '@/learner/day';
import { getHabits } from '@/learner/local';
import { tasksFor, type Task } from '@/learner/selectors';
import { useData } from '@/lib/useData';
import { useTheme } from '@/theme/theme';

const MAX_HABITS = 10;
const DAYS_BACK = 6; // today and the 6 days before, as on the web

/** Daily tasks: prayers, adhkar and own habits, ticked per day (works offline). */
export default function Daily() {
  const t = useT();
  const { c } = useTheme();
  const locale = localeStore.use();
  const [day, setDay] = useState(today());
  const tasks = useData(() => tasksFor(day), [day]);
  const habits = useData(getHabits);
  const [adding, setAdding] = useState(false);
  const [title, setTitle] = useState('');
  const done = tasks?.filter((task) => task.done).length ?? 0;

  const days = Array.from({ length: DAYS_BACK + 1 }, (_, i) => addDays(today(), i - DAYS_BACK));
  const dayLabel = (d: string) => new Intl.DateTimeFormat(locale === 'am' ? 'am-ET' : 'en-GB', { weekday: 'short', timeZone: 'UTC' }).format(new Date(d + 'T12:00:00Z'));

  const add = async () => {
    if (!title.trim()) return;
    if ((habits?.length ?? 0) >= MAX_HABITS) {
      Alert.alert(t('You can have up to :count of your own habits.', { count: MAX_HABITS }));
      return;
    }
    await createHabit(title);
    setTitle('');
    setAdding(false);
  };

  return (
    <Screen padded={false}>
      <Hero eyebrow={t('Daily')} title={t('Daily tasks')}>
        <View className="gap-2">
          <View className="h-2 overflow-hidden rounded-full bg-white/15">
            <View className="h-full rounded-full bg-np-hero-accent" style={{ width: `${tasks?.length ? (done / tasks.length) * 100 : 0}%` }} />
          </View>
          <Text weight="bold" className="text-[13px] text-white/70">{t(':done of :total done today', { done, total: tasks?.length ?? 0 })}</Text>
        </View>
      </Hero>

      <View className="gap-3 px-5">
        <SyncChip />
        <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 8 }}>
          {days.map((d) => (
            <Pressable
              key={d}
              onPress={() => setDay(d)}
              accessibilityRole="radio"
              accessibilityState={{ selected: d === day }}
              className={`h-[64px] w-[52px] items-center justify-center gap-0.5 rounded-2xl ${d === day ? 'bg-np-primary' : 'bg-np-surface'}`}
            >
              <Text weight="bold" className={`text-[11px] ${d === day ? 'text-np-on-primary' : 'text-np-text-muted'}`}>{dayLabel(d)}</Text>
              <Text weight="extra" className={`text-[17px] ${d === day ? 'text-np-on-primary' : 'text-np-text'}`}>{Number(d.slice(8))}</Text>
            </Pressable>
          ))}
        </ScrollView>

        {tasks?.map((task) => <TaskRow key={`${task.id}`} task={task} day={day} />)}

        {adding ? (
          <View className="gap-3 rounded-card border border-np-border bg-np-surface p-4">
            <Field label={t('Your own habit')} value={title} onChangeText={setTitle} placeholder={t('e.g. Read one page of Quran')} maxLength={255} autoFocus onSubmitEditing={add} />
            <View className="flex-row gap-2">
              <Button title={t('Cancel')} variant="secondary" className="flex-1" onPress={() => setAdding(false)} />
              <Button title={t('Add')} className="flex-1" onPress={add} disabled={!title.trim()} />
            </View>
          </View>
        ) : (
          <Pressable onPress={() => setAdding(true)} accessibilityRole="button" className="min-h-[52px] flex-row items-center justify-center gap-2 rounded-2xl border border-dashed border-np-border-strong">
            <Icon name="plus" size={18} color={c.primaryText} />
            <Text weight="bold" className="text-np-primary-text">{t('Add your own habit')}</Text>
          </Pressable>
        )}
      </View>
    </Screen>
  );
}

function TaskRow({ task, day }: { task: Task; day: string }) {
  const t = useT();
  const { c } = useTheme();
  const readUrl = task.read_url;
  const open = () => {
    if (!readUrl) return;
    const [, kind, key] = readUrl.split('/');
    router.push(kind === 'guides' ? `/guide/${key}` : `/lesson/${key}`);
  };
  return (
    <View className={`flex-row items-center gap-3 rounded-2xl border p-3 ${task.done ? 'border-np-success bg-np-success-soft' : 'border-np-border bg-np-surface'}`}>
      <Pressable
        onPress={() => setTask(task, day, !task.done)}
        accessibilityRole="checkbox"
        accessibilityState={{ checked: task.done }}
        accessibilityLabel={task.title}
        className="flex-1 flex-row items-center gap-3"
      >
        <View className={`h-8 w-8 items-center justify-center rounded-lg border-2 ${task.done ? 'border-np-success bg-np-success' : 'border-np-border-strong'}`}>
          {task.done ? <Icon name="check" size={18} color="#FFFFFF" /> : null}
        </View>
        <View className="flex-1 gap-0.5">
          <Text weight="bold" className="text-[15px]">{task.title}</Text>
          {task.description ? <Text numberOfLines={2} className="text-[13px] text-np-text-muted">{task.description}</Text> : null}
        </View>
        <Text weight="bold" className="text-xs text-np-text-muted">{`+${task.points}`}</Text>
      </Pressable>
      {readUrl ? (
        <Pressable onPress={open} accessibilityRole="button" accessibilityLabel={t('Read about :task', { task: task.title })} className="h-10 w-10 items-center justify-center rounded-full bg-np-surface-2">
          <Icon name="book-open" size={18} color={c.primaryText} />
        </Pressable>
      ) : null}
    </View>
  );
}
