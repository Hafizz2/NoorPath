# New Muslim Guide App — PRD

2026-09-22 · @Someone

## 1. Overview & Problem Statement

Amharic-speaking new Muslims currently have one main resource for learning the fundamentals of Islam: *ለአዲስ ሰለምቴ መመሪያ* ("The New Muslim Guide," by Fahd Salim Bahammam, translated and distributed by Modern Guide / Daar Samaa'), available as a long-form PDF/book covering iman, the five pillars, salat, and practical life guidance for new converts.

This format has real limits for how a new revert actually learns today:

- It's dense text with no structure for daily habit-building, no feedback loop, and no way to track progress.
- There's no interactive or gamified path — nothing that turns "I should learn this" into a daily returning habit.
- New Muslims have no community layer to see they aren't alone, or to ask questions and share their journey.
- There's no lightweight way to track the daily practices (salat, dhikr, etc.) a new Muslim is trying to build as habits.

The opportunity: turn this trusted, doctrinally sound source content into a structured, gamified learning product — starting in Amharic, architected from day one so it can scale to more languages and platforms without a rebuild.

## 2. Goals & Success Metrics

**Product goals**

- Ship the first gamified, structured Amharic-language Islamic learning app for new Muslims.
- Prove a content and gamification model that can later be replicated across additional languages without re-architecting the product.
- Turn one-time reading into a daily habit loop (learning + practice tracking + community).
- Give new Muslims a sense of belonging early in their journey, not just information.

**Success metrics (post-launch)**

| Metric | What it tells us |
| --- | --- |
| D1 / D7 / D30 retention | Whether the habit loop (lessons + daily checklist) is sticky |
| Lesson completion rate per path | Whether content is right-sized and engaging |
| Daily checklist completion rate | Whether the routines feature drives real practice, not just app opens |
| Streak length distribution | Health of the core gamification loop |
| Community posts + replies per week | Whether the community feature is actually being used, not just present |
| App store / user rating & qualitative feedback | Whether it's genuinely helping people, not just "gamified" |

These are illustrative starting metrics — exact targets (e.g. "40% D7 retention") should be set once there's a baseline from the first weeks of usage, not guessed pre-launch.

## 3. Target Users / Personas

**Primary — New Amharic-speaking Muslims (reverts)** Ethiopian (or diaspora) adults who recently took shahada. Wide range of literacy and tech comfort. Motivated but often without a local support network or teacher to walk them through the basics. Needs: clear, non-overwhelming structure; reassurance and community; a way to build daily practice, not just knowledge.

**Secondary — Born Muslims wanting a refresher** Amharic-speaking Muslims who want to revisit fundamentals, brush up on fiqh basics, or use the app to support a friend/relative who's converting. Lower priority for MVP design decisions, but they'll naturally use the same content.

**Tertiary (future) — Non-Amharic new Muslims** Once the content/gamification model is proven and a translation team is in place, the same product serves new Muslims in other languages. Not designed for at MVP, but the architecture (admin-managed content, single API) is chosen specifically so this expansion doesn't require rebuilding the app.

## 4. Scope: MVP vs. Later

**In scope for MVP (web app)**

- Admin-managed content hierarchy: Paths → Levels → Lessons → Quizzes
- Freely browsable lessons (no sequential locking/gating)
- Gamification: points, streaks, and badges tied to proven engagement mechanics
- Daily Islamic Routines checklist, tracked and scored separately from lesson quizzes
- Community: "share your story" posts from new Muslims, with moderation
- Admin-postable announcements
- Basic user accounts and progress/points dashboard
- Admin CMS to manage all content and announcements

**Explicitly out of scope for MVP (later phases)**

- Native Android and iOS apps (same backend API, built once the web MVP validates the model)
- Additional languages beyond Amharic
- Offline mode / downloadable lessons
- 1:1 mentor matching or live Q&A with scholars
- Push notifications / reminders engine
- Monetization, donations, or paid content tiers

Keeping MVP web-only, Amharic-only, and API-first is a deliberate choice: it lets the content model, gamification mechanics, and community moderation get tested and fixed once, before multiplying the surface area (platforms × languages).

## 5. Core Features

**5.1 Learning Paths** Content organized as Path → Level → Lesson → Quiz (e.g. a "Foundations of Iman" path with levels covering the two testimonies, the six pillars of faith, etc., drawn from the source guide's structure). All lessons are freely browsable — a user can jump into any lesson without unlocking prior ones, lowering the barrier for someone who wants a specific answer right now rather than working sequentially.

**5.2 Gamification** Points, streaks, and badges layered on top of the learning paths, using proven mechanics from established habit/learning apps (e.g. Duolingo-style streaks and mastery, not custom-invented systems). Points come from completing lessons, passing quizzes, and checklist completion. Care is needed here — see Risks — to keep gamification motivating without trivializing sacred content.

**5.3 Daily Islamic Routines Checklist** A separate, lightweight daily checklist (e.g. five daily prayers, dhikr, Qur'an reading) that awards its own points track, distinct from lesson/quiz points. This is the habit-formation layer — designed to be checked in on daily, independent of whether the user is actively studying a lesson that day.

**5.4 Community** New Muslims can post their conversion story and read others'. Includes likes/comments and a moderation queue, since this is sensitive, identity-linked content (see Risks — safety and moderation).

**5.5 Admin Announcements** Admins can post announcements visible to all users (e.g. new content drops, events, reminders) — separate from the community feed.

**5.6 Admin CMS** All content (paths, levels, lessons, quizzes, checklist items) and announcements are managed through an admin panel, not hardcoded into the app — this is what lets one backend serve web now and Android/iOS later without content duplication.

## 6. Content Architecture (admin-managed, API-first)

Content lives entirely in the database, authored and edited through the admin CMS — never hardcoded into any client. Hierarchy:

```
Path (e.g. "Foundations of Iman")
  └─ Level (e.g. "The Six Pillars of Faith")
       └─ Lesson (e.g. "Belief in the Angels")
            └─ Quiz (attached to the lesson)
```

A single API (REST or GraphQL) exposes this content and serves every client — the MVP web app now, and Android/iOS later — so a lesson edited once in the admin panel updates everywhere immediately, with no per-platform content duplication.

Initial content is adapted from *ለአዲስ ሰለምቴ መመሪያ*, restructured from its book chapters into the Path/Level/Lesson/Quiz format — e.g. its sections on the two testimonies, the six pillars of faith, salat, and "your new life" topics (marriage, name changes, natural practices) map naturally onto distinct paths and levels rather than staying as continuous chapters.

## 7. Technical Architecture

**High-level shape**

- **Backend / API layer**: owns content (paths/levels/lessons/quizzes), users, gamification (points ledger, streaks, badges), the daily routines checklist, community posts, and announcements. Exposes one API consumed by every client.
- **Admin panel**: web-based CMS for content authors to create/edit/reorder paths, levels, lessons, and quizzes, and to post announcements and moderate community posts.
- **MVP client**: web app consuming the API.
- **Future clients**: Android and iOS apps, consuming the exact same API — no separate backend or content pipeline.

**Key data entities**

- Path, Level, Lesson, Quiz (+ Question/Answer)
- User, UserProgress (per lesson/quiz), PointsLedger, Streak, Badge
- ChecklistItem (admin-defined), UserChecklistLog (per day)
- CommunityPost, Comment, ModerationStatus
- Announcement

**Notable technical considerations**

- Gamification logic (streak calculation, badge triggers) should live server-side so it behaves identically across web/Android/iOS.
- Community posts and comments need a moderation flag/state from day one, even if moderation is manual at MVP.
- Content versioning (or at least an edited/published distinction) in the CMS avoids new-Muslim-facing content changing under someone mid-lesson.
- Multi-language support (Path/Level/Lesson content in more than one locale) is worth designing into the schema now, even though only Amharic ships at MVP, since it's already an explicit later-phase goal.

## 8. Content & Localization Plan

**Phase 1 — Founder-built (Amharic, MVP)** The app infrastructure and the initial Amharic content are built by Hafiz directly: restructuring *ለአዲስ ሰለምቴ መመሪያ* into the Path/Level/Lesson/Quiz format, writing the daily checklist items, and seeding the admin CMS. This keeps content quality and doctrinal accuracy tightly controlled while the product itself is still being validated.

**Phase 2 — Dedicated content/translation team** Once the Amharic MVP is live and the content model is proven, a separate team takes over ongoing content updates and expands into additional languages. Because content is fully admin-managed and API-served, this team works entirely inside the CMS — no engineering involvement needed to add a language or update a lesson.

**Open item to resolve before content work starts**: confirm rights/permission to adapt *ለአዲስ ሰለምቴ መመሪያ* content for this app — the book is published by Modern Guide / Daar Samaa' for free charitable distribution, but restructuring it into an interactive product is a different use than the original PDF distribution and is worth explicitly clearing.

## 9. Roadmap / Phases

| Phase | Focus | Key deliverables |
| --- | --- | --- |
| 0 — Foundation | Content structuring & API design | Path/Level/Lesson/Quiz schema, admin CMS skeleton, first Amharic path restructured from the source guide |
| 1 — MVP | Web app launch | Freely browsable lessons, quizzes, points, daily routines checklist, community posts, announcements — Amharic only |
| 2 — Engagement polish | Retention & community depth | Streaks/badges refinement based on real usage data, moderation tooling improvements, expanded checklist options |
| 3 — Native apps | Android & iOS | Native clients built against the same API — no new content pipeline |
| 4 — Scale | Multi-language & team handoff | Localization workflow live, dedicated content/translation team onboarded, additional languages added |

This is a sequencing guide, not a committed timeline — dates should be set once Phase 0/1 scope is broken into engineering tasks.

## 10. Risks, Open Questions & Assumptions

**Risks**

- **Content rights** — need to confirm permission to adapt the source guide's content into an interactive app, beyond its original free-PDF distribution.
- **Sacred content vs. gamification** — points/streaks/badges must be designed carefully so learning about iman, salat, etc. doesn't feel trivialized or like a game score is the point.
- **Community moderation** — conversion stories are sensitive and sometimes carry real personal risk (family, social, or safety implications depending on the poster's context); moderation and privacy controls need to be solid from day one, not bolted on later.
- **Doctrinal accuracy at scale** — once a separate translation team is producing content in more languages, maintaining doctrinal review/approval becomes harder than when Hafiz is the sole author.
- **One-person build risk** — Phase 1 content + infrastructure both depend on Hafiz; no redundancy yet if that capacity is constrained.

**Open questions**

- Which specific gamification mechanics (streak rules, badge triggers, leaderboard or not) will be adopted, and from which proven reference model?
- What's the moderation workflow for community posts — pre-publish review, or post-publish + reporting?
- What tech stack (backend framework, database, hosting) will the API and admin CMS be built on?
- What's the timeline and structure for standing up the Phase 2 translation/content team?
- Is there a monetization or funding model in mind at all, even if not built into MVP?

**Assumptions**

- MVP targets web only; Android/iOS are additive later phases against the same API.
- Content will remain free to end users at least through MVP.
- Hafiz builds Phase 0–1 himself before any team is brought on for content.
