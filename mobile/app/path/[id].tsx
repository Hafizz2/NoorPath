import { router, useLocalSearchParams } from 'expo-router';
import { Pressable, View } from 'react-native';

import { Icon } from '@/components/Icon';
import { Card, Hero, ProgressBar, Screen, Text } from '@/components/ui';
import { getPath } from '@/content/repo';
import { useT } from '@/i18n';
import { getProgress } from '@/learner/local';
import { starsFor } from '@/learner/quiz';
import { useData } from '@/lib/useData';
import { useTheme } from '@/theme/theme';

/** One journey's map: its units (levels) and lessons, with what's done and what's next. Every lesson can be opened. */
export default function PathScreen() {
  const t = useT();
  const { c } = useTheme();
  const { id } = useLocalSearchParams<{ id: string }>();
  const data = useData(async () => ({ path: await getPath(Number(id)), progress: await getProgress() }), [id]);
  const path = data?.path;
  if (!data) return null;
  if (!path) {
    return (
      <Screen padded={false}>
        <Hero back title={t('Not found.')} />
      </Screen>
    );
  }

  const lessons = path.levels.flatMap((level) => level.lessons);
  const done = lessons.filter((l) => data.progress.get(l.id)?.completed_at).length;
  const nextId = lessons.find((l) => !data.progress.get(l.id)?.completed_at)?.id;

  return (
    <Screen padded={false}>
      <Hero back eyebrow={t('Journey')} title={path.title} subtitle={path.description}>
        <View className="gap-2">
          <View className="h-2 overflow-hidden rounded-full bg-white/15">
            <View className="h-full rounded-full bg-np-hero-accent" style={{ width: `${lessons.length ? (done / lessons.length) * 100 : 0}%` }} />
          </View>
          <Text weight="bold" className="text-[13px] text-white/70">{t(':done of :total lessons', { done, total: lessons.length })}</Text>
        </View>
      </Hero>

      <View className="gap-5 px-5">
        {path.levels.map((level) => {
          const levelDone = level.lessons.filter((l) => data.progress.get(l.id)?.completed_at).length;
          return (
            <View key={level.id} className="gap-2.5">
              <View className="flex-row items-center justify-between">
                <Text weight="extra" className="flex-1 text-lg" accessibilityRole="header">{level.title}</Text>
                <Text weight="bold" className="text-[13px] text-np-text-muted">{`${levelDone}/${level.lessons.length}`}</Text>
              </View>
              {level.lessons.map((lesson) => {
                const p = data.progress.get(lesson.id);
                const complete = !!p?.completed_at;
                const current = lesson.id === nextId;
                return (
                  <Pressable
                    key={lesson.id}
                    onPress={() => router.push(`/lesson/${lesson.id}`)}
                    accessibilityRole="button"
                    accessibilityLabel={`${lesson.title}${complete ? ', ' + t('Completed') : ''}`}
                    className={`flex-row items-center gap-3 rounded-2xl border p-3.5 ${current ? 'border-np-accent bg-np-accent-soft' : 'border-np-border bg-np-surface'}`}
                  >
                    <View className={`h-10 w-10 items-center justify-center rounded-full ${complete ? 'bg-np-success' : current ? 'bg-np-accent' : 'bg-np-surface-2'}`}>
                      <Icon name={complete ? 'check' : current ? 'play' : 'book-open'} size={18} color={complete || current ? '#FFFFFF' : c.textMuted} />
                    </View>
                    <View className="flex-1 gap-0.5">
                      <Text weight="bold" className="text-[15px]">{lesson.title}</Text>
                      {complete && p?.quiz_score_percent !== null && p?.quiz_score_percent !== undefined ? (
                        <View className="flex-row gap-0.5">
                          {[1, 2, 3].map((n) => (
                            <Icon key={n} name={n <= starsFor(p.quiz_score_percent) ? 'star-filled' : 'star'} size={13} color={c.accent} />
                          ))}
                        </View>
                      ) : current ? (
                        <Text weight="bold" className="text-xs text-np-accent-text">{t('Up next')}</Text>
                      ) : null}
                    </View>
                    <Icon name="chevron-right" size={18} color={c.textFaint} />
                  </Pressable>
                );
              })}
            </View>
          );
        })}

        {path.next_path && done === lessons.length ? (
          <Card onPress={() => router.replace(`/path/${path.next_path!.id}`)} className="gap-2">
            <Text weight="extra" className="text-[13px] uppercase tracking-wider text-np-primary-text">{t('Next journey')}</Text>
            <Text weight="extra" className="text-lg">{path.next_path.title}</Text>
            <ProgressBar value={0} />
          </Card>
        ) : null}
      </View>
    </Screen>
  );
}
