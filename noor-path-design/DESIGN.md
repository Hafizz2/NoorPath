# Noor Path — Design Handoff

A mobile learning app for new Muslims. Each lesson is a level on a winding, Candy-Crush-style road.
Visual style: dark "night" background, soft blurred color blobs, frosted-glass surfaces, candy-like 3D level bubbles, emerald + gold accents.

This folder is the complete design. Build the real app from it.

```
noor-path-design/
├── DESIGN.md          ← this file: tokens, screens, flows, rules
├── canvas.json        ← screen list + their canvas positions (reference only)
├── screens/*.dc.html  ← one file per screen: exact layout, sizes, colors, copy, interactions
└── images/*.svg       ← course / lesson illustrations used by the screens
```

## How to read the `.dc.html` screen files

Each screen is HTML with **inline styles**. Treat them as the pixel spec (390 × 844 phone frame; the Journey map is 390 × 1660 because it scrolls).
They use a small template syntax — translate it into your framework's equivalents:

| In the file | Means |
|---|---|
| `{{name}}` | a value computed in the `renderVals()` function at the bottom of the file |
| `<sc-for list="{{items}}" as="item">…</sc-for>` | repeat for each item (a list / `map`) |
| `<sc-if value="{{cond}}">…</sc-if>` | render only when `cond` is true |
| `onClick="{{handler}}"` | event handler defined in `renderVals()` |
| `class Component extends DCLogic { … }` | the screen's state + logic (like a React class component: `this.state`, `setState`) |
| `<a href="X.dc.html">` | navigate to screen X |
| `<script src="./support.js">`, `<x-dc>`, `<helmet>` | design-tool plumbing — ignore |

Everything visual (padding, radius, font size, color) is in the `style="…"` attributes — copy those values exactly.

## Design tokens

### Colors
| Token | Value | Use |
|---|---|---|
| `bg` | `#0D0A1F` | app background (deep night indigo) |
| `text` | `#FFFFFF` | primary text |
| `text-muted` | `rgba(255,255,255,0.74)` | secondary text, captions |
| `gold` (primary action) | `#FFC857` | primary buttons, current level, highlights |
| `gold-shadow` | `#D9962B` | the solid 5px "candy" shadow under gold buttons (`box-shadow: 0 5px 0 #D9962B`) |
| `gold-soft` | `#FDE68A` | links, eyebrow labels on dark |
| `ink` | `#1A1033` | text on gold buttons |
| `emerald` | `#10B981` | brand accent, progress start |
| `emerald-light` | `#34D399` / `#6EE7B7` | success ticks, citations, labels |
| `emerald-deep` | `#059669` / `#065F46` / `#064E3B` | checked states, completed bubbles, bubble shadow |
| `violet` | `#7C3AED` | background blob |
| `cyan` | `#06B6D4` / `#67E8F9` | background blob, gems |
| `flame` | `#FF8A3D` | streak |
| `heart` | `#FF6B8B` | likes, lives |

Progress bars: track `rgba(255,255,255,0.14)`, fill `linear-gradient(90deg, #10B981, #FFC857)`, fully rounded.

### Glass surface (used everywhere)
```css
background: rgba(255,255,255,0.09);
backdrop-filter: blur(22px) saturate(160%);
border: 1px solid rgba(255,255,255,0.2);
box-shadow: inset 0 1px 0 rgba(255,255,255,0.28), 0 14px 34px rgba(6,3,24,0.4);
```
Radii: cards 24–30px, buttons 16–20px, chips/pills 999px, bottom nav 28px, phone frame 44px.

### Background blobs
3–4 per screen, absolutely positioned circles 260–420px, `radial-gradient(circle at 40% 40%, <color>, transparent 68%)`, `filter: blur(50–60px)`, opacity 0.3–0.8. Colors from emerald / violet / cyan / gold. They are what make the glass visible — keep them.

### Typography
- Display / headings: **Bricolage Grotesque** 800 (Google Fonts). H1 30–40px, H2 20–25px, tight letter-spacing (−0.3 to −0.8px).
- Body / UI: **Figtree** 400–800. Body 15–17px, line-height 1.5–1.65. Labels 12–13px.
- Eyebrows: 12px, 700–800, uppercase, letter-spacing 1px, `gold-soft`.
- Arabic text: **Amiri**, 27px, `dir="rtl"`, line-height 1.9.

### Candy level bubbles (Journey map)
- Completed: 64px circle, `radial-gradient(circle at 34% 28%, #D1FAE5 0%, #34D399 28%, #059669 68%, #065F46 100%)`, `box-shadow: 0 6px 0 #064E3B, 0 14px 22px rgba(0,0,0,.45)`, white number, 1–3 gold stars on top.
- Current: 86px gold bubble (`#FFF7D6 → #FFD76E → #F5A623 → #C97A0A`), glow, pulsing ring (scale .85→1.25, fade, 1.8s loop), "You stopped here · Resume" glass tooltip.
- Locked: 60px glass circle with lock icon; special nodes: gift (bonus chest), bolt (boss level), trophy at the end.
- Road: thick winding path (dark fill with light glass edge + dotted center line); the completed part is overlaid with an emerald→gold trail.

### Icons
Simple 24×24 stroke icons (2px, round caps) — inline SVG in the files. Use Lucide or a similar set in the real app.

## Screens & flow

```
Login ──► Home ◄──────────────── bottom nav: Home · Journey · Daily · Community · Profile
  │        │
Signup ────┘ "Continue where you stopped" ─► Journey map ─► Level 6 ─► Wudu guide (Learn) ─► Lesson quiz ─► Level complete ─► Journey map
                                              └─ current level (7) ─► Lesson quiz
```

| File | Screen | Key content & behavior |
|---|---|---|
| `Login.dc.html` | Log in | Logo mark, "Welcome back", email/phone + password (show/hide toggle), forgot password, Log in, continue with phone / Google, link to sign up |
| `Signup.dc.html` | Sign up | Name, email/phone, password (show/hide); **"Where are you on your journey?"** single-select: just took shahada / learning about Islam / Muslim a while (use it to pick the starting level); terms checkbox; Create account |
| `Main.dc.html` | Home | Greeting "Assalamu alaikum", streak + gems chips, "Continue where you stopped" card (image, chapter, level, progress, CTA), horizontal course cards, bottom nav |
| `Map.dc.html` | Journey road | 12 levels in 3 chapters (Faith foundations / Purification / Your first prayer), chapter ribbons, stars, current-level tooltip, trophy; header with back, course progress, hearts, gems |
| `Learn.dc.html` | Lesson content (article) | **Long-form page, not cards**: full-bleed hero image + title + meta, paragraphs, Qur'an pull quote, H2 sections, full-bleed video with play/pause, numbered steps, inline image with caption, "Good to know" note, Arabic dua + transliteration + meaning, bullet list, next lesson link. Sticky glass header with reading-progress bar (updates on scroll); sticky "take the quiz" CTA. This is the template for all lessons — content is a mix of text / image / video / quote blocks |
| `Lesson.dc.html` | Quiz question | Progress, hearts, question, image, hadith note, 4 single-select answers, Check answer |
| `Complete.dc.html` | Level complete | 3 stars, "MashaAllah! Level complete", XP / accuracy / time, streak + gems reward, Next level / Review |
| `Daily.dc.html` | Daily tasks | Week streak strip, progress ring (count/total, conic gradient), 5 daily prayers toggles, 6 habit checkboxes (Qur'an page, morning/evening adhkar, lesson, sadaqah, dua), "Add your own task" |
| `Community.dc.html` | Community | Filter chips, posts (avatar initial, name, "Muslim since", time, tag, text, optional image), like toggle with count, comments, share; gold **+** floating button opens a "Share your story" bottom sheet (textarea, tag chips, Post) — posting adds the post to the top |
| `Profile.dc.html` | Profile | Avatar with gradient ring, name, handle, "Muslim since [DATE]", 4 stat tiles, badges (one locked), journey progress, settings list with a working prayer-reminders switch |

## Content rules
- Religious content (Qur'an, hadith, rulings) must be reviewed by a qualified teacher before release. Cite sources as shown (e.g. "Sahih Muslim 234"). Where madhhabs differ, stick to points most scholars agree on, or note the difference.
- Illustrations contain **no people or animals** — geometric patterns, objects, architecture only.
- Warm, simple, non-judgmental tone for new Muslims.
- Sample data (names, posts, counts, video) are placeholders. `[DATE]` = real per-user value.

## Build notes
- Mobile-first, 390pt wide reference; respect safe areas; touch targets ≥ 44px.
- Keep text contrast ≥ 4.5:1 (gold buttons use dark `ink` text for this reason).
- The lesson article should be data-driven: a lesson = ordered list of blocks (`hero`, `paragraph`, `heading`, `quote`, `video`, `image`, `step`, `note`, `arabic`, `list`, `next`).
- Level states: `completed(stars 0–3)`, `current`, `locked`, plus special types `chest`, `boss`.
