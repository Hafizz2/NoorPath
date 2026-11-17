> **Replaced (November 2026).** Rihla for Android is now a React Native (Expo) app in
> [`mobile/`](../mobile/README.md), with its own offline database. This Trusted Web
> Activity guide is kept for reference only — do not follow it for new releases. The
> web app moved from the site root to `/app`; the root is now the landing page.

# Rihla on Google Play (Trusted Web Activity)

The Android app is a thin wrapper (a *Trusted Web Activity*, about 1 MB) around the
website at `https://app.<your-domain>`. Everything — design, lessons, offline use —
comes from the website, so a fix deployed to the server reaches Android, iPhone and
the web at the same time. You only rebuild the Android app to change its icon, name
or package.

## Before you start

1. The site runs on **HTTPS** at its final address, e.g. `https://app.example.com`
   (installing, offline use and the Play Store app all require HTTPS).
2. Check the PWA in Chrome: open the site → DevTools → *Lighthouse* → "Progressive
   Web App", or *Application → Manifest*. There should be no installability errors.
3. Install Node.js 18+ and a Java JDK 17 (Bubblewrap can download the JDK and the
   Android SDK for you on first run).

## 1. Build the Android app with Bubblewrap

```bash
npm i -g @bubblewrap/cli
mkdir rihla-android && cd rihla-android
bubblewrap init --manifest https://app.example.com/manifest.webmanifest
```

Answer the questions:

| Question | Answer |
|---|---|
| Domain | `app.example.com` |
| Application name / short name | `Rihla` |
| Application ID (package) | e.g. `com.example.rihla` — **cannot change after publishing** |
| Display mode | `standalone` |
| Status bar / navigation colour | `#13294B` (navy) |
| Splash background | `#FFFFFF` (white, the logo's own background, so the splash is seamless) |
| Icon | `https://app.example.com/images/icons/icon-512.png` (maskable: `maskable-512.png`) |
| Signing key | let Bubblewrap create one; **back up the `.keystore` file and its passwords** |

Then build:

```bash
bubblewrap build
```

This produces `app-release-bundle.aab` (upload to Play) and `app-release-signed.apk`
(install on a phone to test).

## 2. Link the app and the site (removes the browser bar)

Android only hides the address bar if the site confirms the app belongs to it.

1. Get the SHA-256 fingerprint(s):
   - your upload key: `bubblewrap fingerprint` (or `keytool -list -v -keystore android.keystore`);
   - **and** Google's app-signing key: Play Console → your app → *Test and release →
     App integrity → App signing key certificate → SHA-256*.
2. On the server, set in `.env`:

   ```
   ANDROID_PACKAGE_NAME=com.example.rihla
   ANDROID_SHA256_FINGERPRINTS=AA:BB:...:01,CC:DD:...:02
   ```

   then `php artisan config:cache`.
3. Check `https://app.example.com/.well-known/assetlinks.json` shows the package and
   fingerprints. (Google's checker: https://developers.google.com/digital-asset-links/tools/generator)

If the app opens with a browser bar at the top, the fingerprints don't match yet.

## 3. Publish on Google Play

1. Play Console → *Create app* (one-time USD 25 developer account).
2. Upload `app-release-bundle.aab` to *Internal testing* first; install it on a few
   jemea members' phones from the testing link.
3. Fill in the store listing (Amharic and English), content rating, data safety
   (the app collects name, email, phone, city — used for the account only), and
   privacy policy URL: `https://app.example.com/terms`. Account deletion URL:
   `https://app.example.com/account/delete`. Images: app icon
   `public/images/icons/icon-512.png`, feature graphic
   `public/images/brand/play-feature-graphic.png` (1024 × 500).
4. Promote to *Production* when testing looks good.

## Updating

- **Content, design, features:** deploy the website. No new Android build needed.
- **Offline app files changed** (`public/sw.js` precache list): bump `VERSION` in
  `public/sw.js` so phones pick up the new files.
- **New logo:** replace `resources/brand/rihla-logo.png` (the logo on white, as
  large as you have it), run `php artisan rihla:brand`, bump `VERSION` in `public/sw.js`.
- **Icon, name, colours, package:** edit `twa-manifest.json` in `rihla-android`, bump
  `appVersionCode`, `bubblewrap build`, upload the new `.aab`.

## iPhone

Apple doesn't allow this kind of wrapper on the App Store, so iPhone users open
`https://app.example.com` in Safari → *Share* → *Add to Home Screen*. It then opens
full-screen with the Rihla icon and works offline like on Android.
