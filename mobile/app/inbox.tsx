import { useEffect } from 'react';
import { View } from 'react-native';

import { api } from '@/api/client';
import { Icon } from '@/components/Icon';
import { NoorCard } from '@/components/noor';
import { Empty, Hero, Screen, Text } from '@/components/ui';
import { kvSet } from '@/db/database';
import { localeStore, useT } from '@/i18n';
import { noticesStore } from '@/learner/local';
import { isOnline } from '@/net/network';
import { useTheme } from '@/theme/theme';

/**
 * Notifications: gifts and messages the team sent (admin → Users → Give a
 * gift / Send a message). Opening it marks them as read, here and on the server.
 */
export default function Inbox() {
  const t = useT();
  const { c } = useTheme();
  const notices = noticesStore.use();
  const locale = localeStore.use();

  useEffect(() => {
    if (!notices.some((n) => !n.read)) return;
    const read = notices.map((n) => ({ ...n, read: true }));
    noticesStore.set(read);
    kvSet('notices', read).catch(() => undefined);
    if (isOnline()) api('/me/inbox/read-all', { method: 'POST' }).catch(() => undefined);
  }, []); // eslint-disable-line react-hooks/exhaustive-deps

  const when = (iso: string) =>
    new Intl.DateTimeFormat(locale === 'am' ? 'am-ET' : 'en-GB', { day: 'numeric', month: 'long', hour: '2-digit', minute: '2-digit' }).format(new Date(iso));

  return (
    <View className="flex-1 bg-np-bg">
      <Hero back title={t('Notifications')} subtitle={t('Gifts, badges and messages from the Rihla team.')} />
      <Screen className="pt-2">
        {notices.length === 0 ? (
          <Empty icon="bell" title={t('No notifications yet')} text={t('When the team sends you a gift or a message, it shows here.')} />
        ) : (
          notices.map((notice) => (
            <NoorCard key={notice.id} style={{ padding: 16, flexDirection: 'row', gap: 14 }}>
              <View className={`h-12 w-12 items-center justify-center rounded-2xl ${notice.kind === 'message' ? 'bg-np-primary-soft' : 'bg-np-accent-soft'}`}>
                <Icon name={notice.kind === 'gift' ? 'gift' : notice.kind === 'badge' ? notice.icon || 'award' : 'mail'} size={22} color={notice.kind === 'message' ? c.primary : c.accentText} />
              </View>
              <View className="min-w-0 flex-1 gap-1">
                <Text weight="extra" className="text-[15px]">{notice.title}</Text>
                <Text className="text-[14px] leading-[21px] text-np-text-muted">{notice.body}</Text>
                {notice.kind === 'gift' && notice.gems ? (
                  <View className="flex-row items-center gap-1.5 pt-1">
                    <Icon name="gem" size={14} color={c.gem} />
                    <Text weight="bold" className="text-[13px]" style={{ color: c.gem }}>{t('+:count gems added to your bag', { count: notice.gems })}</Text>
                  </View>
                ) : null}
                <Text className="pt-1 text-[12px] text-np-text-faint">{when(notice.created_at)}</Text>
              </View>
            </NoorCard>
          ))
        )}
      </Screen>
    </View>
  );
}
