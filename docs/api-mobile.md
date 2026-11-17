# Rihla API for the Android app

Base URL: `https://rihla.yebirhandana.com/api/v1`. JSON in, JSON out. Send
`Accept: application/json` and `Accept-Language: am` (or `en`). Signed-in calls send
`Authorization: Bearer <token>`.

The web app (`/app`) uses the same endpoints with its session cookie, so accounts and
progress are shared.

## Sign-in

| Call | Body | Answer |
|---|---|---|
| `POST /auth/register` | `name, email, password (8+), phone, city_id` **or** `city_other` (a typed town: matched to a city or added hidden for the team to review), `shahada_date (Y-m-d, approximate is fine), locale?, device_name?` | `201 {token, user, state}` |
| `POST /auth/login` | `email, password, device_name?` | `{token, user, state}` · `401` wrong password |
| `GET /auth/me` | — | `state` (see below) |
| `POST /auth/logout` | — | deletes this device's token |
| `DELETE /me` | — | deletes the account (Play requirement) |
| `GET /cities` | — | for the sign-up form |
| `GET /support` | — | `{telegram, telegram_url, phone, phone_url}` — Help & support contacts (admin: Settings → Help & support); also in the core package as `support` |

Tokens last 90 days and are renewed by `/sync` (see below), so a learner who opens the
app at least once a month while online is never logged out.

## Offline content

`GET /content/manifest?locale=am` → (supports `If-None-Match`)

```json
{
  "format": 1,
  "version": "9ef0f28e336125e2",
  "locale": "am",
  "first_unit": { "package": "path-26", "level_id": 32 },
  "packages": [
    { "id": "core", "kind": "core", "title": "…", "order": 0, "checksum": "sha256:…", "bytes": 18234,
      "url": "…/api/v1/content/package/core?locale=am",
      "media": { "image": {"count": 3, "bytes": 120000}, "audio": {…}, "video": {…}, "file": {…} } },
    { "id": "search", … },
    { "id": "path-26", "kind": "path", … }
  ]
}
```

`GET /content/package/{id}?locale=am` → the package JSON. Its SHA-256 must equal
`checksum`; if not, fetch the manifest again (content changed meanwhile).

- `core`: `guides`, `guide_categories`, `checklist_items`, `badges`, `features`
  (`community_replies`), `support` (Help & support contacts), `cities`, `pages`, `announcements`.
- `search`: `search_index` (the same index the web app searches offline).
- `path-{id}`: `path` (with `levels[].lessons[]` summaries) and `lessons` (full lessons:
  blocks, quiz with answers). No personal progress.
- Every package: `media[]` = `{ref, url, kind: image|audio|video|file, bytes, md5, level_id}`.
  `ref` is the exact string used inside the package JSON; replace it with the local file.
  Check each downloaded file's **MD5**.

Setup downloads all packages, all images, and audio/video where
`package == first_unit.package && level_id == first_unit.level_id`. Later, compare
`version`; download only packages whose `checksum` changed.

## POST /sync

```json
{ "events": [
  { "id": "6f1c…uuid", "type": "lesson.complete", "at": "2026-11-17T08:12:00+03:00", "payload": { "lesson_id": 241 } }
] }
```

Up to 200 events, applied in order. Each `id` (UUID made on the phone) is applied once;
sending it again returns the first answer with `"duplicate": true`.

| type | payload |
|---|---|
| `lesson.complete` | `lesson_id` |
| `quiz.submit` | `lesson_id, answers: [{question_id, answer}]` (server re-grades) |
| `checklist.set` | `item_id` or `item_client_id` (the event id of a `checklist.create`), `date: Y-m-d, completed: bool` |
| `checklist.create` | `title` |
| `post.create` | `body, title?, tag?` (`My story` · `Milestone` · `Question`) — waits for a moderator |
| `comment.create` | `post_id, body` — only when `features.community_replies` |
| `post.like` | `post_id, liked: bool` |
| `report.create` | `type: post|comment, id, reason: spam|offensive|harmful|false_info|other, details?` |
| `user.block` | `user_id, blocked: bool` |

`at` decides the learner's day for streaks and daily tasks; it may be up to 30 days old
(older daily-task days are refused). Answer:

```json
{ "results": [ { "id": "…", "type": "…", "status": "applied|rejected", "duplicate": true, "result": {…}, "message": "…" } ],
  "state": { … }, "content_version": "9ef0…", "token": "only when renewed" }
```

A `rejected` event is final: drop it from the queue (show `message` if useful). Network
errors or `5xx`: keep the queue and retry later. `401`: sign in again (keep the queue).

## state

Returned by login, register, `/auth/me` and `/sync`. The phone replaces its copy with it.

`user` · `stats {points_total, gems_total, current_streak_days, longest_streak_days, last_activity_date}` ·
`progress [{lesson_id, completed_at, quiz_score_percent, quiz_passed}]` ·
`checklist_logs [{item_id, date}]` (last 31 days) · `habits` (own daily habits) ·
`badges {earned [{id, earned_at}], total}` · `my_posts` · `my_comments` · `blocked_user_ids` ·
`server_time` · `today` · `timezone`.

## Community (online)

`GET /community/posts?page=` (hides blocked people) · `GET /community/posts/{id}` (with replies) ·
`POST /community/posts/{id}/comments` · `POST /community/posts/{id}/report` ·
`POST /community/comments/{id}/report` · `POST|DELETE /users/{id}/block`.
