# Android permissions

Every permission in the final app must be listed here with its reason. Libraries sometimes
add permissions on their own; `mobile/app.config.ts` removes everything not listed below
(`android.blockedPermissions`).

## Allowed

| Permission | Why | User sees |
|---|---|---|
| `INTERNET` | Sign in, download lessons, sync progress | — |
| `ACCESS_NETWORK_STATE` | Know when the phone is back online (sync, Wi-Fi-only downloads) | — |
| `POST_NOTIFICATIONS` (Android 13+) | Daily reminders, and gifts, messages, badges and announcements from the team (push) | Rihla's own "Turn on notifications" window first; Android's question only after "Turn on" |
| `RECEIVE_BOOT_COMPLETED` | Keep the scheduled daily reminders after the phone restarts | — |
| `VIBRATE` | Reminder notification vibration | — |
| `WAKE_LOCK` (if a library adds it) | Notification delivery | — |

## Removed (must NOT be in the build)

`RECORD_AUDIO` (expo-audio adds it by default — the app only plays audio), `CAMERA`, all
location, all storage/media read and write, `SYSTEM_ALERT_WINDOW`, `SCHEDULE_EXACT_ALARM`,
`USE_EXACT_ALARM` (reminders are inexact; Play reserves exact alarms for alarm/calendar
apps), `REQUEST_INSTALL_PACKAGES` (the app never installs APKs), `READ_PHONE_STATE`,
`FOREGROUND_SERVICE_MEDIA_PLAYBACK` (no background playback), `com.google.android.gms.permission.AD_ID`
(no ads or advertising ID).

## Check a build (every release)

Download the built APK (or extract one from the AAB with `bundletool build-apks --mode=universal`)
and list its permissions with the Android SDK's `aapt`:

```bash
aapt dump permissions rihla.apk
```

Or in Android Studio: *Build → Analyze APK… → AndroidManifest.xml*.

The list must contain only the "Allowed" ones (plus permissions that Android or Play adds
automatically and that need no declaration, such as `<package>.DYNAMIC_RECEIVER_NOT_EXPORTED_PERMISSION`).
Anything else: add it to `blockedPermissions` (if unused) or to this file and the Data safety
form (if truly needed) **before** uploading.
