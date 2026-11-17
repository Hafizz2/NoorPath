import Constants from 'expo-constants';

/** Build-time settings from app.config.ts (extra). */
const extra = (Constants.expoConfig?.extra ?? {}) as { siteUrl?: string; apiUrl?: string; distribution?: string };

export const SITE_URL = (extra.siteUrl ?? 'https://rihla.yebirhandana.com').replace(/\/$/, '');
export const API_URL = extra.apiUrl ?? `${SITE_URL}/api/v1`;
/** "play": the Google Play build. "direct": the APK from the website (may mention newer APKs). */
export const DISTRIBUTION: 'play' | 'direct' = extra.distribution === 'direct' ? 'direct' : 'play';
export const APP_VERSION = Constants.expoConfig?.version ?? '1.0.0';

export const LINKS = {
  privacy: `${SITE_URL}/privacy`,
  terms: `${SITE_URL}/legal/terms`,
  deleteAccount: `${SITE_URL}/account/delete`,
  forgotPassword: `${SITE_URL}/app/forgot-password`,
  website: SITE_URL,
  download: `${SITE_URL}/download/android`,
};
