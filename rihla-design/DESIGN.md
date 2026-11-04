# Rihla — Design Handoff

**Rihla** (رحلة, "journey") is a mobile learning app for new Muslims. Short lessons sit on a calm path. The app also has daily prayer and habit tracking and a supportive community.
Style: professional, calm, and easy for non-technical users. Navy and gold, with a light and a dark mode.

```
rihla-design/
├── DESIGN.md                 ← this file: tokens, components, screens, rules
├── canvas.json               ← screen list + canvas positions (reference only)
├── screens/light/*.dc.html   ← light mode screens (pixel spec)
├── screens/dark/*.dc.html    ← dark mode screens (pixel spec)
└── images/*.svg              ← navy + gold line illustrations
```

## How to read the `.dc.html` files

Each screen is HTML with **inline styles** on a 390 × 844 phone frame. The Journey screen is 390 × 2172 because it scrolls. Copy sizes, colors, spacing and copy exactly. The files use a small template syntax:

| In the file | Means |
|---|---|
| `{{name}}` | a value computed in `renderVals()` at the bottom of the file |
| `<sc-for list="{{items}}" as="item">` | repeat for each item |
| `<sc-if value="{{cond}}">` | render only when true |
| `onClick="{{handler}}"` | event handler from `renderVals()` |
| `class Component extends DCLogic` | screen state + logic (`this.state`, `setState`) |
| `<a href="X.dc.html">` | navigate to screen X (dark files link to `XDark.dc.html`) |
| `support.js`, `<x-dc>`, `<helmet>` | design-tool plumbing; ignore it |

## Design tokens

| Token | Light | Dark | Use |
|---|---|---|---|
| `bg` | `#F6F5F1` | `#0B1220` | app background |
| `surface` | `#FFFFFF` | `#121B2D` | cards, inputs |
| `surface2` | `#EFEDE6` | `#18233A` | subtle fills |
| `border` | `#E3DFD4` | `#25324A` | 1px borders, dividers |
| `text` | `#0F1B2D` | `#EDF0F5` | primary text |
| `muted` | `#556074` | `#A2ACBD` | secondary text |
| `faint` | `#8B93A1` | `#6E7A90` | placeholders, chevrons (icons only) |
| `primary` (button bg) | `#13294B` navy | `#D4A646` gold | main buttons, active nav |
| `onPrimary` | `#FFFFFF` | `#0B1220` | text/icons on primary |
| `accentText` | `#8C6516` | `#DDB867` | links, eyebrows, small gold text |
| `gold` | `#C59A3F` | `#D4A646` | icons, current-lesson ring |
| `goldSoft` | `#F4EAD2` | `rgba(212,166,70,.14)` | soft highlight panels, chips |
| `tint` | `#E8EDF5` | `rgba(212,166,70,.10)` | selected option fill |
| `success` / soft | `#2E7D5B` / `#E3F1EA` | `#5CC496` / 14% | correct answer, done |
| `danger` / soft | `#B3423A` / `#F8E5E3` | `#E8847A` / 14% | wrong answer, likes, log out |
| `hero` | `#13294B` | `#14244A` | navy header panels |

On the navy header, text is `#FFFFFF`, secondary text is `rgba(255,255,255,.72)` and accents are `#D4A646`.

**Typography**
- Headings: **Newsreader** (serif) 600. Sizes: H1 28–40, H2 20–25.
- Body and UI: **Manrope** 400–800. Body 15–17. Labels 13–14. **Minimum text size is 13px**, except nav labels at 12.5px.
- Arabic: **Amiri**, 26px, RTL.

**Shape and depth.** Corner radius is 16 for cards, 12 for inputs and buttons, 999 for chips, and 28 for the bottom of header panels. Light-mode cards have a soft shadow; dark mode uses borders instead.

## Core components
- **Navy header + overlapping card.** Every main screen starts with a plain navy panel: no background pattern, rounded bottom corners. The first white card overlaps it by about 56px.
- **Floating bottom nav.** It floats 16px above the bottom with a 12px side inset and is 74px tall. Every tab shows an **icon and a text label**, and the active tab is a filled primary pill. Tabs: Home · Journey · Daily · Community · Profile.
- **Primary button.** 52px tall, primary bg, bold 16px. There's one main action per screen.
- **Option row** (quiz, sign-up). 60–70px tall, 1px border. When selected it gets a 2px primary border, a tint fill and a check circle.
- **Progress.** Thin rounded bars or a ring drawn with a conic gradient.
- **Journey path.** Lessons zig-zag along a dotted line, with the completed part solid.
  - Completed: 56px primary circle with a small check badge.
  - Current: gold circle with a halo, plus an "Up next" card with a Start button.
  - Locked: outlined circle with a lock badge.
  - Each node has a tappable label card, and chapter banners carry a picture and a progress ring.

## Screens & flow

```
Welcome 1 ─► Welcome 2 ─► Sign up ─► Home
   └── Skip / "I already have an account" ─► Log in ─► Home
Home ─► Journey ─► (finished lesson) Lesson article ─► Quiz ─► Lesson complete ─► Journey
Bottom nav: Home · Journey · Daily · Community · Profile
```

| File | Screen | Notes |
|---|---|---|
| `Onboard1` / `Onboard2` | Welcome | Language button + Skip; illustration with floating example cards; dots; Next / Get started |
| `Login` | Log in | Email/phone, password show/hide, forgot, phone/Google |
| `Signup` | Sign up | Name, email/phone, password; "Where are you on your journey?" (3 choices, sets starting level); terms |
| `Main` | Home | Greeting, streak, notifications; next prayer + 5 prayer times; Continue card; Today's goals ring; Courses row + "See all"; Reminder of the day |
| `Map` | Journey | Course header with % ring and stats; 3 chapters × 4 lessons; certificate at end |
| `Learn` | Lesson article | Long-form page mixing text, quote, video, steps, images, Arabic dua, glossary ("Words to know"); floating back/save/share; reading-progress line; floating "Take the quiz" bar |
| `Lesson` | Quiz | One question, A–D options, Check answer (disabled until chosen), Correct / Not quite bottom sheet. No lives or penalties |
| `Complete` | Lesson complete | Medal, answers correct + streak, Up next card |
| `Daily` | Daily tasks | Progress ring, week strip, 5 prayers with times ("NEXT" badge), 6 habits with plain explanations, add task |
| `Community` | Community | "What's on your heart today?" composer, tabs, post cards with like toggle, + button opens share sheet |
| `Profile` | Profile | Avatar, "Muslim since [DATE]", 3 stats, current course, badges, settings (reminders switch, appearance light/dark, mentor, language, help, log out) |

## Content & UX rules
- **Explain every Islamic term** the first time it appears: inline "(meaning)", a subtitle, or a "Words to know" box.
- Keep gamification gentle: show streak and progress only, with no lives, penalties or leaderboards.
- Religious content (Qur'an, hadith, rulings) **must be reviewed by a qualified teacher**. Cite sources (e.g. "Sahih Muslim 234"). Mark Qur'an translations as "translation of the meaning".
- Illustrations show **no people or animals**: objects, architecture and geometry only.
- Prayer times shown are samples; calculate them from the user's location in the real app.
- Plan for localization: English first, then Amharic (and Afaan Oromo).
- Sample names, posts and numbers are placeholders. `[DATE]` stands for a real per-user value.
- Accessibility: touch targets ≥ 44px; text contrast ≥ 4.5:1; real buttons and labels.

## Suggested Claude Code prompt
> Read `rihla-design/DESIGN.md` and the files in `screens/light` and `screens/dark`. Build the Rihla app in **[Flutter / Kotlin Compose / React Native]** with a light and dark theme from the tokens table. Start with the theme, then shared components (navy header, overlapping card, floating nav with labels, primary button, option row, progress ring). Then build screens one by one in the flow order, matching layouts exactly.
