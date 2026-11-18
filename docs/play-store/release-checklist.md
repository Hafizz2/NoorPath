# Release checklist (every upload)

## Code and build

- [ ] `cd mobile && npm run check` passes (translations, TypeScript, unit tests).
- [ ] `node scripts/missing-lang.mjs` — 0 missing (every screen has Amharic).
- [ ] Laravel: `php artisan test` passes on the server code being deployed.
- [ ] `version` in `mobile/app.config.ts` raised if this is a user-visible release.
- [ ] Built with `npm run build:aab` (Play) / `npm run build:apk` (website) — never a
      `preview`/`development` build.
- [ ] Permissions checked (`permissions.md` → "Check a build").
- [ ] Targets **API 36** (required for new apps and updates since 31 Aug 2026; Expo SDK 58
      already does — re-check after any Expo upgrade).
- [ ] APK size noted (the direct APK should stay under ~40 MB; AAB downloads are smaller).

## Server

- [ ] Live site serves `/privacy` (real policy), `/legal/terms`, `/account/delete` without login.
- [ ] `/api/v1/content/manifest?locale=am` answers quickly (packages build on first request after
      content changes).
- [ ] `/.well-known/assetlinks.json` lists `com.yebirhandana.rihla` and the right SHA-256(s).
- [ ] The reviewer test account (`app-access.md`) still signs in.

## On a real Android phone (install from the Play testing link or the APK)

- [ ] Fresh install → welcome screen in Amharic; language switch works.
- [ ] Sign-up and log-in with **airplane mode on** show the "You need internet…" message.
- [ ] Log in → "Setting up Rihla…" completes; turn airplane mode on halfway through, then off:
      setup continues where it stopped.
- [ ] **Airplane mode on**, then: open lessons, play the first unit's audio, take a quiz,
      tick daily tasks, add a habit, write a story → all work (no sync messages are shown;
      Settings → Sync now shows how many changes are waiting).
- [ ] Airplane mode off → within a minute Settings → Sync now says "Everything is saved"; the same progress shows on the
      website (`/app`) for the same account.
- [ ] Force-close the app offline and reopen: still signed in, everything still there.
- [ ] Settings → Reminders on → permission prompt → set a time 2 minutes ahead → the
      notification arrives (also offline).
- [ ] Settings → Download all audio shows a size; Wi-Fi only blocks it on mobile data.
- [ ] A recording or video over 5 MB is not downloaded in setup: it streams online and shows
      "Save for offline · size"; after saving, it plays in airplane mode.
- [ ] Community: report a story and block its author → they disappear; the report is in the
      admin under *Community → Reports*.
- [ ] Dark mode (phone setting) looks right on every main screen.
- [ ] Delete account works (use a throwaway account, not the reviewer account).

## Play Console

- [ ] Release notes in Amharic and English.
- [ ] Data safety still matches what the app does (`data-safety.md`).
- [ ] "Review release" shows no errors; read every warning.
