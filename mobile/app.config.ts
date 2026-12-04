import type { ConfigContext, ExpoConfig } from 'expo/config';

/**
 * Rihla for Android (and, later, iOS).
 *
 * RIHLA_DISTRIBUTION: "play" (Google Play build, the default) or "direct" (the
 * APK offered on the website). Only the direct build may tell people that a
 * newer APK exists; the Play build never links to APK downloads (Play policy).
 * RIHLA_API_URL: the site; the API is at {url}/api/v1.
 */
const distribution = process.env.RIHLA_DISTRIBUTION === 'direct' ? 'direct' : 'play';
// Firebase (push notifications from the team): google-services.json from the Firebase console,
// next to this file locally, or as the EAS file secret GOOGLE_SERVICES_JSON (see mobile/README.md).
const googleServicesFile = process.env.GOOGLE_SERVICES_JSON ?? (require('fs').existsSync('./google-services.json') ? './google-services.json' : undefined);

const siteUrl = (process.env.RIHLA_SITE_URL ?? 'https://rihla.yebirhandana.com').replace(/\/$/, '');

export default ({ config }: ConfigContext): ExpoConfig => ({
  ...config,
  name: 'Rihla',
  owner: 'hafiz_j3',
  slug: 'rihla',
  scheme: 'rihla',
  version: '1.1.0',
  // Any orientation and window size (Android 16 ignores locks on tablets and foldables);
  // on wide screens the layout stays phone-width, centred (app/_layout.tsx).
  orientation: 'default',
  icon: './assets/icon.png',
  userInterfaceStyle: 'automatic',
  backgroundColor: '#FAF8F5',
  primaryColor: '#093D3F',
  platforms: ['android', 'ios'],
  android: {
    package: 'com.yebirhandana.rihla',
    ...(googleServicesFile ? { googleServicesFile } : {}),
    // versionCode is managed by EAS (eas.json: appVersionSource "remote", autoIncrement).
    adaptiveIcon: {
      foregroundImage: './assets/adaptive-icon.png',
      backgroundColor: '#093D3F',
    },
    // Android's automatic backup could restore an old database next to a lost login; the
    // learner's progress lives on the server, so nothing is lost by turning it off.
    allowBackup: false,
    // Only what the app uses. Everything else a library might add is removed here
    // (Play reviews every permission; see docs/play-store/permissions.md).
    permissions: ['android.permission.INTERNET', 'android.permission.ACCESS_NETWORK_STATE', 'android.permission.POST_NOTIFICATIONS', 'android.permission.RECEIVE_BOOT_COMPLETED', 'android.permission.VIBRATE'],
    blockedPermissions: [
      'android.permission.RECORD_AUDIO',
      'android.permission.CAMERA',
      'android.permission.ACCESS_FINE_LOCATION',
      'android.permission.ACCESS_COARSE_LOCATION',
      'android.permission.ACCESS_BACKGROUND_LOCATION',
      'android.permission.READ_EXTERNAL_STORAGE',
      'android.permission.WRITE_EXTERNAL_STORAGE',
      'android.permission.READ_MEDIA_IMAGES',
      'android.permission.READ_MEDIA_VIDEO',
      'android.permission.READ_MEDIA_AUDIO',
      'android.permission.SYSTEM_ALERT_WINDOW',
      'android.permission.SCHEDULE_EXACT_ALARM',
      'android.permission.USE_EXACT_ALARM',
      'android.permission.REQUEST_INSTALL_PACKAGES',
      'android.permission.READ_PHONE_STATE',
      'android.permission.FOREGROUND_SERVICE_MEDIA_PLAYBACK',
      'com.google.android.gms.permission.AD_ID',
    ],
    intentFilters: [
      {
        // rihla links (shared lessons, emails) open in the app once the site's
        // /.well-known/assetlinks.json lists this app's signing key.
        action: 'VIEW',
        autoVerify: true,
        data: [{ scheme: 'https', host: new URL(siteUrl).host, pathPrefix: '/app' }],
        category: ['BROWSABLE', 'DEFAULT'],
      },
    ],
  },
  ios: {
    bundleIdentifier: 'com.yebirhandana.rihla',
    supportsTablet: false,
    infoPlist: { ITSAppUsesNonExemptEncryption: false },
  },
  plugins: [
    'expo-router',
    'expo-sqlite',
    'expo-secure-store',
    'expo-localization',
    'expo-web-browser',
    'expo-font',
    ['expo-audio', { microphonePermission: false }],
    ['expo-video', { supportsBackgroundPlayback: false, supportsPictureInPicture: false }],
    [
      'expo-notifications',
      { icon: './assets/notification-icon.png', color: '#093D3F', defaultChannel: 'reminders' },
    ],
    [
      'expo-splash-screen',
      { image: './assets/splash-icon.png', imageWidth: 180, resizeMode: 'contain', backgroundColor: '#FAF8F5', dark: { image: './assets/splash-icon.png', backgroundColor: '#061B1C' } },
    ],
    [
      'expo-build-properties',
      {
        android: {
          // Smaller APK/AAB: R8 shrinking and unused resources removed.
          enableProguardInReleaseBuilds: true,
          enableShrinkResourcesInReleaseBuilds: true,
          // The direct-download APK only ships the CPU types phones in use have.
          buildArchs: ['arm64-v8a', 'armeabi-v7a'],
          usesCleartextTraffic: false,
        },
      },
    ],
  ],
  experiments: { typedRoutes: false },
  extra: {
    siteUrl,
    apiUrl: `${siteUrl}/api/v1`,
    distribution,
    eas: { projectId: process.env.EAS_PROJECT_ID ?? '8a68c4fa-b2db-43f6-a4f5-79c0c46469c1' },
  },
});
