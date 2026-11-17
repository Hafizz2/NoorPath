import { router } from 'expo-router';
import { useState } from 'react';
import { Alert, View } from 'react-native';

import { Button, Field, Hero, Screen, Segmented, Text } from '@/components/ui';
import { useT } from '@/i18n';
import { createPost } from '@/learner/actions';

const TAGS = ['My story', 'Milestone', 'Question'] as const;

/** Share a story. Works offline: it is sent when there is a connection, then waits for a moderator. */
export default function Compose() {
  const t = useT();
  const [title, setTitle] = useState('');
  const [body, setBody] = useState('');
  const [tag, setTag] = useState<(typeof TAGS)[number]>('My story');
  const [busy, setBusy] = useState(false);

  const send = async () => {
    setBusy(true);
    await createPost({ title, body, tag });
    setBusy(false);
    Alert.alert(t('Thank you for sharing'), t('Your story has been submitted and is awaiting review.'));
    router.back();
  };

  return (
    <Screen padded={false}>
      <Hero back title={t('Share your story')} subtitle={t('Stories are read by a moderator before others see them. Please be kind and respectful.')} />
      <View className="gap-4 px-5">
        <Segmented value={tag} onChange={setTag} options={TAGS.map((value) => ({ value, label: t(value) }))} />
        <Field label={t('Title (optional)')} value={title} onChangeText={setTitle} maxLength={255} />
        <Field label={t('Your story')} value={body} onChangeText={setBody} multiline maxLength={5000} style={{ minHeight: 160, textAlignVertical: 'top', paddingTop: 14 }} />
        <Text className="text-right text-xs text-np-text-faint">{`${body.length}/5000`}</Text>
        <Button title={t('Send for review')} icon="send" onPress={send} disabled={body.trim().length < 3} loading={busy} />
      </View>
    </Screen>
  );
}
