import * as Device from 'expo-device';
import * as SecureStore from 'expo-secure-store';

import { api, setApiToken, setUnauthorizedHandler } from '@/api/client';
import type { LearnerState, ServerUser } from '@/content/types';
import { kvGet, kvSet } from '@/db/database';
import { localeStore } from '@/i18n';
import { clearLearner, loadLearner, replaceFromServer, saveUser } from '@/learner/local';
import { createStore } from '@/lib/store';
import { forgetPushToken } from '@/notifications/reminders';
import { clearQueue, pendingCount } from '@/sync/queue';

/**
 * Who is signed in. The token lives in the phone's secure storage
 * (expo-secure-store, Android Keystore), so the learner stays signed in
 * offline for as long as they like; /sync renews it before it expires.
 *
 * "expired": the server refused the token (it was deleted or ran out). The
 * learner signs in again; actions waiting in the queue are kept for them.
 */
const TOKEN_KEY = 'rihla.token';

export type SessionStatus = 'loading' | 'signedOut' | 'signedIn' | 'expired';
export const sessionStore = createStore<SessionStatus>('loading');

export async function loadSession() {
  await loadLearner();
  const token = await SecureStore.getItemAsync(TOKEN_KEY);
  setApiToken(token);
  setUnauthorizedHandler(() => {
    if (sessionStore.get() === 'signedIn') sessionStore.set('expired');
  });
  const user = await kvGet<ServerUser | null>('user', null);
  sessionStore.set(token && user ? 'signedIn' : user ? 'expired' : 'signedOut');
}

export async function saveToken(token: string) {
  await SecureStore.setItemAsync(TOKEN_KEY, token);
  setApiToken(token);
}

type AuthAnswer = { token: string; state: LearnerState };

async function begin(answer: AuthAnswer) {
  // Someone else signing in on this phone: the last person's data and queue go.
  const owner = await kvGet<number | null>('owner_id', null);
  if (owner !== null && owner !== answer.state.user.id) await clearLearner();
  await kvSet('owner_id', answer.state.user.id);
  await saveToken(answer.token);
  await replaceFromServer(answer.state);
  sessionStore.set('signedIn');
}

const deviceName = () => [Device.manufacturer, Device.modelName].filter(Boolean).join(' ').slice(0, 100) || 'Android';

export async function signIn(email: string, password: string) {
  await begin(await api<AuthAnswer>('/auth/login', { method: 'POST', auth: false, body: { email: email.trim(), password, device_name: deviceName() } }));
}

export type RegisterForm = {
  name: string;
  email: string;
  password: string;
  phone: string;
  /** A city from the list, or city_other: the name they typed (the team reviews new cities). */
  city_id?: number;
  city_other?: string;
  /** Y-m-d, possibly approximate; none when Muslim since birth. */
  shahada_date?: string;
  born_muslim?: boolean;
};

export async function register(form: RegisterForm) {
  await begin(
    await api<AuthAnswer>('/auth/register', {
      method: 'POST',
      auth: false,
      body: { ...form, email: form.email.trim(), locale: localeStore.get(), device_name: deviceName() },
    }),
  );
}

export type ProfileForm = Omit<RegisterForm, 'email' | 'password'>;

/** "Edit my details" (needs internet): the server checks it like the web form, then the phone keeps the answer. */
export async function updateProfile(form: ProfileForm) {
  const answer = await api<{ user: ServerUser }>('/me/profile', { method: 'POST', body: { ...form, name: form.name.trim(), phone: form.phone.trim() } });
  await saveUser(answer.user);
}

/** Signs out on this phone. Unsent actions would be lost, so the screen asks first (pendingCount). */
export async function signOut() {
  await forgetPushToken();
  await api('/auth/logout', { method: 'POST', timeoutMs: 5000 }).catch(() => undefined);
  await SecureStore.deleteItemAsync(TOKEN_KEY);
  setApiToken(null);
  await clearQueue();
  await clearLearner();
  sessionStore.set('signedOut');
}

/** After the account was deleted on the server. */
export async function forgetAccount() {
  await SecureStore.deleteItemAsync(TOKEN_KEY);
  setApiToken(null);
  await clearQueue();
  await clearLearner();
  sessionStore.set('signedOut');
}

export const hasUnsentChanges = () => pendingCount.get() > 0;
