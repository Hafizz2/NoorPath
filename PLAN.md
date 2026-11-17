# Rihla — restructure + Android app: implementation plan

Status: **approved 2026-11-17.** Decisions: `sync_events` table yes · `content_reports` + `user_blocks` yes · prayer reminders skipped for now · `/sync` accepts actions up to 30 days old · TWA doc marked as replaced · package `com.yebirhandana.rihla` · Play audience 13+ (religious learning, not "designed for children") · landing screenshots captured from the app in Amharic and English, shown in iOS- and Android-style phone frames.

Target domain: `rihla.yebirhandana.com`

| URL | What |
|---|---|
| `/` | New Blade landing page (marketing, download / use-web-app) |
| `/app/...` | The existing PWA, moved here |
| `/api/v1/...` | REST API (already exists; extended) |
| `/admin` | Filament admin (stays where it is) |
| `/privacy`, `/terms`, `/account/delete` | Public legal pages (Play Store needs stable public URLs) |

---

## 1. Audit: what exists today

### Stack
- Laravel 12, PHP 8.2, MySQL (XAMPP locally), Filament 3 admin, Spatie translatable (content stored as JSON per locale; **Amharic first**, English second, more locales by adding `lang/{code}.json`).
- **Sanctum 4 is already installed** (`personal_access_tokens` table exists). Tokens expire after 90 days (`SANCTUM_EXPIRATION_MINUTES`). The web pages use session-cookie Sanctum (`statefulApi()`).
- Web push (minishlink/web-push, VAPID), Google sign-in (Socialite), spatie/laravel-backup, an hourly reminder command.
- Test suite: 19 feature test files (including `OfflineAppTest`). Baseline run is noted at the end of this file.

### How the PWA works (important for the move)
- The Blade pages are **thin shells**: routes pass only an ID (`pages.lesson-show` gets `lessonId`), and the page fetches its data from `/api/v1/...` with Alpine.js. So the PWA is already an API client — good news for the mobile app: most endpoints already exist.
- Shared CSS/JS are served by Laravel at `/assets/app.css`, `/assets/app.js`, `/assets/lang/{locale}.js` (versioned, cached a year; `App\Support\AppAssets`).
- `NOOR_BASE` (= `url('/')`) is used by `noorUrl()` for **both** page links and API calls. Pages hard-code paths like `noorUrl('/lessons/' + id)` (about 25 places in Blade/JS).
- **Service worker** `public/sw.js` (VERSION `v5`): scope = site root. Network-first for pages and `/api/*` (4 s timeout), stale-while-revalidate for static files, range-request support for saved audio/video, offline fallback page `/offline`, push notifications. Caches: `rihla-static-v5`, `rihla-pages`, `rihla-api`, `rihla-media`.
- **"Download for offline"** (`noorDownloads`): saves a journey's pages + API answers + images/audio into those caches.
- **Outbox** (`noorOutbox`, localStorage `rihla-outbox-v1`): offline writes (lesson complete, quiz submit, checklist ticks) are replayed in order when back online. Not truly idempotent server-side, except checklist ticks (`date` + `completed` makes them "set" operations).
- **Manifest** `public/manifest.webmanifest`: `id: "./"`, `start_url: "./"`, `scope: "./"`, shortcuts `./checklist`, `./journey`.
- `public/.htaccess` redirects trailing slashes (`/app/` → `/app`). This matters for the service-worker scope (see Phase 1).

### Routes (web)
`/`, `/offline`, `/search`, `/about`, `/terms`, `/journey`, `/courses`, `/paths/{path}`, `/lessons/{lesson}`, `/lessons/{lesson}/quiz|complete` (auth), `/community`, `/community/{post}`, `/announcements`, `/guides`, `/guides/{guide}`, `/checklist`, `/mentors`, `/profile`, `/profile/edit`, `/welcome/details`, `/login`, `/register`, `/forgot-password`, `/reset-password/{token}`, `/email/verify/...`, `/auth/google/redirect|callback`, `/account/delete`, `/locale`, `/admin-preview`, `/.well-known/assetlinks.json`.

### Routes (API, `/api/v1`) — already there
- Auth: `POST auth/register`, `POST auth/login`, `POST auth/logout`, `GET auth/me`, `DELETE me` (account deletion).
- Content: `paths`, `paths/{path}` (levels + lessons), `lessons/{lesson}` (blocks, quiz questions **including `correct_index`** so quizzes already grade offline), `guides`, `guides/{guide}`, `announcements`, `cities`, `pages/{page}`, `search/index`.
- Progress: `lessons/{id}/complete`, `lessons/{id}/quiz/submit`, `questions/{id}/check`, `me/progress`, `me/badges`, `me/continue`.
- Daily tasks: `checklist/today`, `checklist` (create own habit), `checklist/{item}/toggle` (idempotent with `date` + `completed`, accepts up to 7 days back).
- Community: `community/posts` (list, show, create → status `pending` until moderated), `posts/{id}/like`. **There is no endpoint to create a comment/reply** (the `comments` table exists).
- Reminders/push/notices.

### Data model (relevant tables)
`users` (role, locale, points_total, gems_total, current/longest streak, last_activity_date, phone, city_id, muslim_since…), `paths → levels → lessons → quizzes → questions`, `user_lesson_progress` (unique user+lesson), `points_ledger`, `badges`/`user_badges`, `checklist_items` (shared or per-user custom) / `user_checklist_logs` (unique user+item+date), `community_posts`/`comments`/`post_likes`, `guides`, `pages`, `cities` (name only — **no coordinates**), `mentors`, `announcements`, `notifications`, `push_subscriptions`.

Media lives on the `public` disk (`/storage/...`): images (webp), audio/video compressed by ffmpeg.

### Things the audit turned up that affect the plan
1. **Prayer reminders were deliberately removed** (migration `2026_09_27_090100_..._drop_prayer_reminders`). Adding `adhan` prayer reminders would bring a removed feature back, and cities have no coordinates. → Question for you (see §4).
2. **No reply endpoint** for community. "Queue posts and replies offline" needs a new `POST community/posts/{post}/comments` endpoint (table already exists, no schema change).
3. **Play Store UGC policy** requires in-app **report** and **block** for user-generated content. Community has moderation (pending → approved) but no report/block. This needs two small new tables. → Needs your approval.
4. **Tokens expire after 90 days.** An app that is offline for a long time would get logged out. Plan: the `/sync` response re-issues a fresh token when the current one has less than 30 days left.
5. **Streaks are computed from server time** (`recordActivity()` uses now). Offline actions synced later would count on the wrong day. `/sync` will use the event's client date (clamped: never in the future, at most 30 days back).
6. The existing `docs/android-play-store.md` describes a **TWA (Bubblewrap)** app. The React Native app replaces that plan. I will mark the doc as superseded (not delete it) unless you say otherwise.
7. The PWA design is **custom CSS tokens** (`--np-*` in `assets/app-css.blade.php`), not Tailwind utility classes. Fonts: Manrope, Noto Sans/Serif Ethiopic, Amiri, Newsreader. For the app I'll port the tokens into the NativeWind theme so colours/spacing/fonts match exactly.

---

## 2. Phases

Each phase ends with: tests green, a commit, and a summary to you. I stop and ask before any schema change marked **[schema]**.

### Phase 1 — Move the PWA to `/app` + landing page  ✅ done 2026-11-17

> Done as planned, with these notes: `/about` and `/terms` stay inside the app (`/app/about`, `/app/terms`); the public policy pages for the Play listing are `/privacy` and `/legal/terms`. API paths such as a daily task's `read_url` stay app-relative (`/guides/wudu`). Instead of copying old saved pages as-is (their HTML still had the old links), the new worker re-downloads each saved page at its `/app` address and drops the old copy. Screenshots: the owner adds them to `public/images/landing/{am,en}/` (see the README there); until then the frames show a logo placeholder.

**Routing**
- Wrap all learner-facing web routes in `Route::prefix('app')`. Route **names stay the same**, so every `route('...')` in Blade keeps working.
- Stay at the root: `/admin`, `/api`, `/assets/*`, `/sanctum`, `/storage`, `/up`, `/.well-known/assetlinks.json`, `/email/verify/{id}/{hash}` (links already in inboxes), `/reset-password/{token}`, `/auth/google/callback` (registered in Google Console), `/account/delete`, `/terms`, `/about`, new `/privacy`.
  - For the auth links I'll keep root aliases that **301 to `/app/...`**, so already-sent emails and the Google redirect URI keep working.
- **301 redirects for every old URL** (`/journey`, `/lessons/12`, `/checklist`, …) → `/app/...`, so bookmarks, shared links and installed home-screen icons don't break.
- Login/logout redirects and `EnsureProfileIsComplete` updated to `/app`.

**Client JS**
- Split `NOOR_BASE` into `NOOR_BASE` (= `/app`, for pages) and `NOOR_ROOT` (= site root, for `/api`, `/sanctum`, `/assets`, `/storage`). `noorUrl()` picks the right one by prefix, so the ~25 call sites don't each need editing. Speculation rules (prerender) restricted to `/app/*`.
- Works in the XAMPP subfolder too (`/YeneMenged/public/app`).

**Service worker**
- Serve the worker at `/app/sw.js` from a Laravel route (no session, `Cache-Control: no-cache`, `Service-Worker-Allowed: /app`) and register it with scope `/app`. (Scope `/app/` would not cover the page `/app` itself, because `.htaccess` strips trailing slashes.)
- Inside the worker: `BASE` = `/app/`, `ROOT` = `/`. API (`/api/v1/*`), `/assets/*`, `/storage/*` and fonts are handled by origin + path, not by "starts with BASE". Same strategies, same cache names → **API and media caches carry over unchanged**.
- Bump `VERSION` to `v6`. On activate, **migrate the `rihla-pages` cache**: copy saved pages from `/lessons/5` to `/app/lessons/5`, so journeys people already downloaded for offline still open offline.
- Replace root `/sw.js` with a tiny **retirement worker**: it unregisters itself and does not touch the shared caches. Old installs pick it up on their next visit.

**Manifest**
- Keep the file at `/manifest.webmanifest` (same URL, so Chrome can update installed apps in place). Set `id: "/"` (keeps installed apps' identity), `start_url: "/app"`, `scope: "/app"`, shortcuts → `/app/checklist`, `/app/journey`.
- Landing page: if opened in standalone mode (an old home-screen icon pointing at `/`), it redirects to `/app` immediately.

**Landing page** (`/`, new Blade view, Amharic first with the language switch, light/dark tokens, no Alpine data calls so it is fast and cacheable)
- Hero, features (journey, daily tasks, quizzes, offline, community, guides), screenshots, FAQ.
- "Download for Android" → `/download/android` (redirects to `ANDROID_APK_URL` now, `ANDROID_PLAY_URL` later — config change only, no deploy).
- "Use the web app" → `/app`.
- Platform detection in the browser (user agent + `navigator.userAgentData`): Android → download button is primary; iOS → web app is primary + a 3-step "Share → Add to Home Screen" guide (shown in Safari only; other iOS browsers get "open this page in Safari"); desktop → web app primary.
- Screenshots: I'll capture them from the running app if possible; otherwise placeholders until you send real ones.

**Tests / checks**
- Update existing feature tests for the new URLs. New tests: every old URL 301s to `/app/...`; `/app/sw.js` headers; manifest values; landing page renders in `am` and `en`; API still works with session auth from `/app` pages.
- Manual check (I'll run the server locally and walk through it, and give you a short phone checklist): log in, open a lesson, quiz, tick a daily task, download a journey, go offline, reload, everything opens; outbox replays when back online.

### Phase 2 — API: Sanctum, content manifest/packages, `/sync`  ✅ done 2026-11-17

> Done; reference for the app in `docs/api-mobile.md`. Notes: the search index is its own `search` package (it changes with every lesson edit; `core` rarely does). Package files live in `storage/app/content-packages`, with the version counter in a file there (survives `cache:clear`). **Community replies were switched off in the product before this work**, so the reply endpoint and `comment.create` exist but stay off until `COMMUNITY_REPLIES=true`; the app reads `features.community_replies` from the core package. Reports are handled in the admin under Community → Reports.

**Auth** (existing endpoints kept as they are; the PWA and the app share accounts and progress because it is the same `users` table)
- `POST /auth/register`, `POST /auth/login` (with a `device_name`; token named after the device), `POST /auth/logout`, `GET /auth/me`.
- `/auth/me` returns the user + full progress state (same shape as `/sync` returns), so the app can fill its database in one call after login.

**Content packages** (no schema change: computed and cached, cache busted by model `saved`/`deleted` events)
- One package per **path (journey)**, plus one `core` package (guides, daily task items, badges, cities, pages, search index, announcements). Per locale (`?locale=am`).
- `GET /content/manifest` →
  ```json
  { "version": "c4f1…", "locale": "am", "packages": [
      { "id": "path-3", "kind": "path", "title": "…", "order": 1,
        "checksum": "sha256:…", "bytes": 48213,
        "media": { "image": { "count": 41, "bytes": 2104000 },
                   "audio": { "count": 12, "bytes": 18300000 },
                   "video": { "count": 2, "bytes": 31000000 } } } ] }
  ```
  `version` = hash of all package checksums for that locale.
- `GET /content/package/{id}` → paths/levels/lessons (blocks), quizzes with answers (as today), plus a `media` list: `{ url, kind, bytes, md5, level_id }`. Media checksums are **MD5** because the phone can compute MD5 of a file natively (Expo `File.md5`), without loading it into JS; the package JSON itself is verified with SHA-256. `ETag` + gzip.
- Only published content; same visibility rules as the existing endpoints.

**`POST /sync`** — **[schema]** needs one new table:
- `sync_events`: `id`, `user_id`, `client_event_id` (UUID, unique per user), `type`, `client_created_at`, `status` (`applied`/`duplicate`/`rejected`), `result` (JSON), timestamps. The unique key is what makes `/sync` idempotent: an event sent twice returns the stored result the second time.
- Request: `{ "events": [ { "id": "uuid", "type": "...", "at": "2026-11-17T08:12:00+03:00", "payload": {…} } ] }`, max 200 events, processed in order, each in its own DB transaction.
- Event types: `lesson.complete`, `quiz.submit` (answers; the server re-grades), `checklist.set` (item, date, completed), `checklist.create` (own habit, with a client id the response maps to the server id), `post.create`, `comment.create`, `post.like` (set liked true/false), `post.report`, `user.block`.
- Existing logic is reused by moving it from the controllers into small action classes, so the PWA endpoints and `/sync` behave identically.
- Response: per-event results + latest server state: user (points, gems, streak), completed lessons + quiz scores, checklist logs for the last 8 days, own habits, own posts/comments (with status), badges, `server_time`, `content_version`, and a refreshed token if the current one is close to expiry.
- Streak/day rules: event date taken from `at` in the learner's timezone, not in the future, at most 30 days back (checklist keeps its 7-day limit for the PWA endpoint; for `/sync` I suggest 30 days — your call).
- Optional later: the PWA outbox switches to `/sync` too (one code path). Not required for this project.

**Community additions**
- `POST community/posts/{post}/comments` (no schema change).
- **[schema]** Report + block (Play UGC policy): `content_reports` (reporter, reportable type/id, reason, status) and `user_blocks` (user, blocked_user). Blocked users' posts are hidden for the blocker; reports show in Filament for moderators.

Tests: feature tests for manifest/package checksums, every sync event type, duplicates, out-of-order and stale events, token refresh, report/block.

### Phases 3–7 — the Android app  ✅ done 2026-11-17 (one commit; see `mobile/README.md`)

> Built on Expo SDK 58 (React Native 0.88, minSdk 24 / targetSdk 36), NativeWind 4 with the web's `--np-*` tokens as CSS variables, the web's own icon set, and `lang/*.json` as the single source of UI text (121 new Amharic lines added). Notes against the plan below:
> - **Resumable downloads** use SDK 58's `DownloadTask`: files resume byte-for-byte when the app is backgrounded; an interrupted setup restarts from the first unfinished file. Files are named by MD5 (stored once, verified before use).
> - **YouTube videos** play inside the lesson (react-native-webview, YouTube's privacy-enhanced player, fullscreen allowed); uploaded videos play with the native player. Offline, both show "connect to watch".
> - **Search** runs on the phone over the same index and synonyms as the web.
> - **Community replies** UI appears only when the server switch `COMMUNITY_REPLIES` is on (Phase 2 note).
> - **Prayer-time reminders**: skipped, as decided.
> - **Setup size limits** (owner's request): setup downloads pictures ≤ 3 MB and first-unit recordings ≤ 5 MB; bigger files stream online with a per-file "Save for offline · size" button.
> - **Server push to the app**: not built. Reminders are local. Push would need Firebase (FCM), a push-token table and a Data safety update — awaiting the owner's go-ahead.
> - **Not verified here**: running on a real phone / emulator and EAS builds (need your Expo account). Verified: TypeScript clean, unit tests (quiz grading, learner day, search), full Android Metro bundle.

### Phase 3 — Expo app shell + auth (`/mobile`)

- Expo (managed, latest stable SDK at the time, versions pinned), TypeScript strict, Expo Router, NativeWind (Tailwind theme generated from the PWA's `--np-*` tokens, light + dark), fonts bundled with `expo-font` (Manrope, Noto Sans Ethiopic, Noto Serif Ethiopic, Amiri — subset where licences allow).
- **i18n**: UI strings come from the same `lang/am.json` / `lang/en.json` (copied into the app by a script at build time). Amharic is the default; nothing hard-coded.
- Screens: welcome/onboarding (bundled), login, register (with the same profile fields as the web: phone, city, "Muslim since"), forgot password (opens the web page).
- Offline at login/signup → a clear message ("You need internet to sign in the first time") with retry; NetInfo-driven.
- Token in `expo-secure-store`; API client with `Authorization: Bearer`, `Accept-Language`.
- Account deletion in the app (Settings → Delete account → `DELETE /api/v1/me`) — a Play requirement.

### Phase 4 — "Setting up Rihla…" download flow

- After auth: progress screen with steps ("Downloading lessons…", "Downloading pictures…", "Preparing your journey…") and one overall progress bar (by bytes).
- Fetch manifest → download each package → verify SHA-256 → write to **expo-sqlite** (`paths`, `levels`, `lessons`, `questions`, `guides`, `checklist_items`, `badges`, `pages`, `search_index`, `content_packages`).
- Media table `media_files(url, local_path, kind, bytes, md5, package_id, status, attempts)`. Images: all. Audio/video: first unit (first level of the first path) during setup.
- Resumable: per-file status in SQLite + resumable downloads (partial-file resume data saved), so a killed app continues where it stopped; MD5 checked after each file, bad files re-downloaded (max 3 tries, then skipped and retried later in the background).
- Finish → store `content_version` locally → home screen.
- Settings → "Download all audio (≈ 240 MB)" with the size from the manifest; Wi-Fi only by default (toggle), pause/resume, "Remove downloaded audio".
- Storage check before big downloads; clear error if the phone is full.

### Phase 5 — Offline screens + sync queue

- Screens rebuilt in RN to match the PWA: home, journey map, lesson (all block types: text, image, audio, video, quote, Quran/hadith note, etc.), quiz (all question types, graded locally), lesson complete, daily tasks (incl. own habits), progress/badges/streak, guides, search (local index), profile, settings (language, theme, downloads, reminders, delete account, log out).
- Everything reads from SQLite; nothing on these screens needs the network.
- All writes go to `sync_queue` first (`id` UUID, `type`, `payload`, `created_at`, `attempts`, `last_error`) and update local state immediately (optimistic), using the same points/streak rules as the server; the server's state from `/sync` is the final word.
- Background sync on: app start, NetInfo reconnect, app foreground, after each action (debounced). Exponential backoff. *(Changed 2026-11-17 at the owner's request: no sync indicator on screens — sync is silent; the count is only in Settings → Sync now and in the log-out warning.)*
- Community: latest posts/comments cached in SQLite for offline reading; new posts/replies/likes/reports queued; "pending review" badge on own posts.
- Logout with unsynced changes warns first.

### Phase 6 — Notifications + content updates

- `expo-notifications`, **local** scheduled notifications (work offline): daily task reminder and lesson reminder at the hour the user picks (same hours list as the web `ReminderHours`). Android 13+ notification permission asked in context, not at launch. **Inexact** daily triggers only (no exact-alarm permission — Play restricts it).
- Rescheduled after reboot / time-zone change.
- Content updates: when online (start + every 12 h while foreground), compare manifest `version`; download only packages whose checksum changed, in the background, swap them in atomically (one SQLite transaction), remove media no longer referenced.
- Prayer-time reminders with `adhan` — **only if you approve** (see §4).

### Phase 7 — EAS Build, release docs, Play Store pack

- `eas.json` profiles: `development`, `preview` (APK, internal), `production-apk` (APK for direct download), `production` (AAB for Play). iOS sections present but unused.
- `app.config.ts`: package name, versionCode auto-increment (EAS remote), adaptive icon, splash (white, logo), `expo-build-properties` (R8/ProGuard + resource shrinking, Hermes), **blocked permissions** list, `DISTRIBUTION=direct|play` flag (only the direct APK may show "a new version is available on the website"; the Play build never links to APK downloads — Play policy).
- `/mobile/README.md`: setup, run, build, sign, release, versioning, content-update behaviour, troubleshooting.
- `docs/play-store/` (the "strict" pack you asked for — see §3).

---

## 3. Google Play: rules we will follow, and the files you'll get

These are the usual reasons apps like this get rejected or removed; each is handled in the plan.

| Rule | How we handle it |
|---|---|
| **Account required → reviewers need a login** | Provide a working test account in *App content → App access*, plus instructions. The setup download must work for them. |
| **Account deletion** (in-app + web) | In-app: Settings → Delete account. Web: `https://rihla.yebirhandana.com/account/delete` (exists). |
| **Privacy policy** — public, HTML, not PDF, matching the Data safety form | New `/privacy` page (Amharic + English), linked in-app and on the landing page. |
| **Data safety form** must match what the app really does | Exact answers prepared in `docs/play-store/data-safety.md` (name, email, phone, city, "Muslim since", posts, progress; encrypted in transit; deletion available; no ads, no selling). |
| **User-generated content** (community) | Terms acceptance at signup, moderation before publishing (exists), **report** and **block** (Phase 2), moderators act on reports. |
| **Permissions**: only what is used | INTERNET, ACCESS_NETWORK_STATE, POST_NOTIFICATIONS, RECEIVE_BOOT_COMPLETED, VIBRATE. Blocked: storage, location (unless adhan with GPS — see §4), SCHEDULE_EXACT_ALARM, USE_EXACT_ALARM, REQUEST_INSTALL_PACKAGES, SYSTEM_ALERT_WINDOW, camera, mic. |
| **No self-update outside Play** (Device & Network Abuse) | Play build downloads only lesson data/media, never APKs; no "download APK" links inside the Play build. |
| **Target API level** | Use the Expo SDK that targets the API level Play requires at submission time (checked on the day we build). |
| **New personal developer accounts: closed test with ≥ 12 testers for 14 days** before production | Checklist + tester-invite steps in the release doc. Plan for this in the timeline. |
| **APK vs Play signing** | If people install the direct APK and later the Play version, signatures must match or they must uninstall first. Plan: use the same app signing key for both (upload our own key to Play App Signing). Decided before the first public APK. |
| **Android developer verification** (Google's sideloading rules, rolling out by country from 2026) | The directly downloaded APK must come from a verified developer with the package name registered. I'll check the current rollout status for Ethiopia at Phase 7. |
| **Content rating, target audience, ads declaration** | Answers prepared (education, users interact, no ads, target audience 18+ or 13+ — your call, not children). |
| **Store listing** limits | Name ≤ 30 chars, short description ≤ 80, full ≤ 4000, icon 512×512 PNG, feature graphic 1024×500, 2–8 phone screenshots. Amharic + English listing text prepared. |

Files delivered in Phase 7:
- `docs/play-store/README.md` — the step-by-step release procedure (account → app → each Play Console section, in order, with the exact value to enter).
- `docs/play-store/store-listing.md` — title, short/full description (am + en), category, contact details, tags.
- `docs/play-store/data-safety.md` — every Data safety question with our answer.
- `docs/play-store/content-rating.md` — IARC questionnaire answers.
- `docs/play-store/app-access.md` — reviewer instructions + test account template (password not committed).
- `docs/play-store/permissions.md` — every permission in the final manifest and why.
- `docs/play-store/release-checklist.md` — pre-submission checks (versionCode, signing, privacy URL live, deletion URL live, test account works, closed test done).
- Graphics: icon 512, feature graphic 1024×500 (exists: `public/images/brand/play-feature-graphic.png`), screenshot list.
- `/mobile/README.md` — build and release.

---

## 4. Decisions I need from you

1. **Approve the plan** (or change the phases).
2. **[schema] `sync_events` table** for idempotent `/sync` — OK? (Additive, nothing existing changes.)
3. **[schema] `content_reports` + `user_blocks` tables** for Play's UGC policy — OK? (Additive.)
4. **Prayer-time reminders (`adhan`)**: the web app removed prayer reminders on purpose (Sept 2026). Options:
   a. Skip them (recommended unless you want the feature back);
   b. Add them using the user's **city** — needs `latitude`/`longitude` on `cities` **[schema]**, no location permission;
   c. Add them using **phone GPS** — needs location permission, a prominent disclosure screen and Data safety changes.
5. **Old-day limit in `/sync`**: accept offline actions up to **30 days** old (my suggestion) or keep 7 like the web?
6. **TWA doc** (`docs/android-play-store.md`): mark as superseded (my suggestion) or delete?
7. **Package name** for the Android app (cannot change after publishing), e.g. `com.yebirhandana.rihla`.
8. **Target audience age** for Play: 18+ or 13+?
9. **Screenshots** for the landing page: should I capture them from the app, or will you provide them?

## 5. Risks / notes
- Users with the PWA already installed: their icon opens `/`; handled by the standalone redirect + manifest update. Pages saved offline are migrated to the new URLs by the new worker; API/media caches are untouched.
- Universal APK size: Expo apps are ~25–35 MB as a universal APK; the Play AAB download is smaller (~12–18 MB) because Play serves per-device splits. I'll build the direct APK for `arm64-v8a` + `armeabi-v7a` only to keep it small.
- Media sizes: the "Download all audio" size depends on uploaded content; the manifest reports the real number.
- I can run and test the Laravel side fully here. The mobile app I can type-check, lint and unit-test here; running it on a device/emulator and EAS builds need your Expo account and a phone (I'll give you exact commands).

## Baseline test run (before any change)
`php artisan test`: **117 passed, 1 failed** (84 s).
The failure is already there before any change: `ContentImportTest > the starter curriculum replaces old content` expects the importer's counts without the `guides` key it now reports (`'guides' => 0`). It's a one-line test fix; I'll fix it at the start of Phase 1 unless you'd rather keep it separate.
