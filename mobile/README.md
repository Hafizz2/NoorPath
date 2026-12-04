# Rihla for Android (Expo)

The Android app for Rihla: Expo SDK 58 (managed workflow), TypeScript, Expo Router,
NativeWind. It talks to the Laravel site's API (`/api/v1`, see `../docs/api-mobile.md`)
and works offline after a first-run download.

- **Package:** `com.yebirhandana.rihla` (cannot change after the first Play upload)
- **Android:** 7.0+ (minSdk 24), targets Android 16 (targetSdk 36)
- **Site:** `https://rihla.yebirhandana.com` (set `RIHLA_SITE_URL` to point elsewhere)

## How it works

| Part | Where |
|---|---|
| Sign-in (token in Android Keystore via expo-secure-store) | `src/auth/session.ts` |
| First-run "Setting up Rihla…" download, content updates | `src/content/installer.ts`, `src/content/updates.ts`, `app/setup.tsx` |
| Files: MD5-checked, resumable, named by checksum | `src/content/media.ts` |
| Phone database (expo-sqlite) and its migrations | `src/db/database.ts` |
| Learner's data, applied locally, server state replayed | `src/learner/local.ts` |
| Offline actions queue → `POST /api/v1/sync` | `src/sync/queue.ts`, `src/sync/engine.ts` |
| Daily reminders (local, inexact) | `src/notifications/reminders.ts` |
| Design tokens (same as the web) | `src/theme/tokens.ts`, `tailwind.config.js` |
| UI text (same files as the web, Amharic first) | `../lang/*.json` → `src/i18n/lang` (`npm run lang`) |

Lesson content is **not** in the app: it downloads after sign-in (about 0.2 MB of text plus
pictures under 3 MB, and the first unit's recordings under 5 MB). Bigger files stream when
online and have a "Save for offline" button where they play; "Download all audio" is in
Settings (size shown, Wi-Fi only by default). Limits: `AUTO_MAX_*` in `src/content/installer.ts`.
Syncing is silent: no indicators on screens; Settings → Sync now shows what is waiting, and
logging out warns if unsent changes would be lost.

## Develop

Requirements: Node 22, the Expo account `rihla` belongs to, an Android phone or emulator.

```bash
cd mobile
npm install
npm run lang                 # copy ../lang/*.json (also runs before `npm start`)
npx expo run:android         # dev build on a connected phone/emulator (first time)
npm start                    # then just the bundler
```

Against a local Laravel server, set the site the phone can reach, e.g.
`RIHLA_SITE_URL=http://192.168.1.20:8000 npx expo run:android` (and run
`php artisan serve --host 0.0.0.0`). Release builds only allow HTTPS.

Checks (run before every release):

```bash
npm run check                # translations copied, TypeScript, unit tests
node scripts/missing-lang.mjs   # every t('…') has Amharic in ../lang/am.json
npm run bundle:check         # full Android bundle compiles
```

New UI text: write it in English inside `t('…')`, add the Amharic line to `../lang/am.json`
(the website's file), then `npm run lang`.

## Build

One-time setup:

```bash
npm i -g eas-cli
eas login
cd mobile
eas init                     # links the project; copy the projectId it prints
```

Put the project id in EAS as an environment variable `EAS_PROJECT_ID` (or in your shell)
so `app.config.ts` picks it up. Then:

| What | Command | Output |
|---|---|---|
| Test APK for your phone | `npm run build:preview` | APK, direct-download flavour |
| **APK for the website** | `npm run build:apk` | APK (`production-apk`) |
| **AAB for Google Play** | `npm run build:aab` | AAB (`production`) |
| iOS (later) | `eas build -p ios --profile production` | needs an Apple developer account |

`versionCode` is kept by EAS and goes up by one with every production build (APK and AAB
share the counter, so each upload is unique). Raise `version` in `app.config.ts`
(e.g. `1.0.0` → `1.1.0`) for releases people should notice.

### Push notifications (Firebase) — one-time setup

Gifts, messages and new badges from the team reach the phone as push notifications, also
when the app is closed. The phone gets an Expo push token, sends it to the server
(`POST /api/v1/push/devices`), and the server sends through Expo's push service, which
delivers through Firebase Cloud Messaging. Until this is set up, the app still shows them
in the inbox and as a notification at the next sync.

1. [console.firebase.google.com](https://console.firebase.google.com) → *Add project* (e.g.
   "Rihla"; Analytics not needed).
2. *Add app → Android*, package name **`com.yebirhandana.rihla`** → download
   **`google-services.json`** and put it in this `mobile/` folder (it is a client config,
   not a secret; `app.config.ts` picks it up when the file is there).
3. Firebase → *Project settings → Service accounts → Generate new private key* (a JSON
   file — this one **is** secret, keep it out of git).
4. `eas credentials -p android` → *production* → *Google Service Account* → *Manage your
   FCM V1 service account key* → upload the file from step 3. Do the same for the
   *preview* profile if you test with it.
5. Make a new build (`npm run build:aab` / `build:apk`). Push needs a real build — it
   doesn't work in Expo Go.

Server: nothing to configure. Only if you switch on *enhanced push security* at
expo.dev, put its access token in the server's `.env` as `EXPO_ACCESS_TOKEN`.

### Signing — read before the first public build

The **first** production build asks EAS to create the Android keystore. Let it, then:

1. `eas credentials -p android` → *Download credentials* → keep the `.jks` and its passwords in
   two safe places (password manager + offline copy). Losing it means the APK can never be
   updated again.
2. The website APK and the Play app must be signed with the **same key**, or people who
   installed the APK must uninstall it (and lose offline data) to get the Play version. In
   Play Console → *Test and release → App integrity → App signing*, choose **"Use a
   different key / export and upload a key from Java keystore"** and upload this same
   keystore (Play guides you through `pepk`). Do this before the first upload — it can't be
   changed afterwards. Details: `../docs/play-store/README.md`, step 4.
3. Put the SHA-256 fingerprint in the server's `.env` so Android trusts rihla links:
   `ANDROID_SHA256_FINGERPRINTS=<from eas credentials>` (comma-separate it with Play's
   app-signing fingerprint if they differ), then `php artisan config:cache`. Check
   `https://rihla.yebirhandana.com/.well-known/assetlinks.json`.

## Release

### APK on the website

1. `npm run build:apk`, download the `.apk` from the EAS build page.
2. Upload it to the server, e.g. `public/downloads/rihla-1.0.0.apk`.
3. `.env`: `ANDROID_APK_URL=https://rihla.yebirhandana.com/downloads/rihla-1.0.0.apk`,
   then `php artisan config:cache`. The landing page's "Download for Android" now gives it.
4. Install it on a phone from the landing page and run through `../docs/play-store/release-checklist.md`.

The direct APK shows "Check for a newer version" in Settings, which opens the website. It
never downloads or installs APKs itself.

### Google Play

Follow `../docs/play-store/README.md` (account, listing, data safety, closed test, release).
For each later release: `npm run build:aab` → Play Console → *Test and release* → the track →
*Create new release* → upload the `.aab` → release notes (am + en) → review → roll out.
Optional: `eas submit -p android --profile production` uploads to the internal track for you
(needs a Play service account key in `google-service-account.json`, never committed).

When the app is live on Play, set `ANDROID_PLAY_URL=https://play.google.com/store/apps/details?id=com.yebirhandana.rihla`
in `.env`; the landing page then sends Android visitors to Play.

## Troubleshooting

- **Setup stuck at "Downloading…"**: the phone lost its connection; setup continues by
  itself when it comes back (or tap *Try again*). Files already downloaded are kept.
- **Settings → Sync now keeps showing changes waiting**: the phone is offline, or the session
  ended (the app then asks to sign in again; the queue is kept).
- **Lessons didn't update**: content updates are checked when the app opens (at most every
  12 hours) and after a sync reports a new content version. Pull to refresh doesn't exist
  for lessons on purpose — changes arrive by themselves.
- **No reminders**: Android notification permission was refused; Settings → Apps → Rihla →
  Notifications.
