{{-- The app's styles, served as /assets/app.css (cached; see App\Support\AppAssets). --}}
    /*
     * Rihla design tokens (rihla-design/DESIGN.md): teal + gold, light and dark.
     * Pages use only these variables (never raw hex), so a theme is just a set
     * of values. Light is the default; dark follows the phone unless the person
     * picked a theme in Profile (stored as data-theme on <html>).
     */
    :root {
        color-scheme: light;
        --np-telegram: #229ED9;          /* Telegram's own blue, same in both themes */
        --np-bg: #FAF8F5;
        --np-surface: #FFFFFF;
        --np-surface-2: #F1EEE7;          /* quiet fills: tracks, icon tiles */
        --np-border: #E6E1D6;
        --np-border-strong: #D5CEBF;
        --np-text: #0B2526;
        --np-text-muted: #52666A;
        --np-text-faint: #8A9A9C;

        --np-primary: #093D3F;            /* deep teal: main buttons, active nav, ticks */
        --np-primary-press: #062E30;
        --np-on-primary: #FFFFFF;
        --np-primary-soft: #E3EFEE;       /* "tint": selected / done fills */
        --np-primary-text: #8A6422;       /* "accentText": links, eyebrows, small gold text */

        --np-accent: #D4A85E;             /* gold: icons, current lesson, stars */
        --np-accent-soft: #F6ECD9;
        --np-accent-text: #8A6422;
        --np-on-accent: #061B1C;

        --np-hero: #093D3F;               /* deep-teal header panels */
        --np-hero-ink: #093D3F;
        --np-on-hero: #FFFFFF;
        --np-on-hero-muted: rgba(255,255,255,0.72);
        --np-hero-accent: #D4A85E;
        --np-hero-fill: rgba(255,255,255,0.08); /* chips / tiles inside the teal panel */
        --np-progress: #093D3F;

        --np-success: #2E7D5B;
        --np-success-soft: #E3F1EA;
        --np-flame: #C77A2C;
        --np-gem: #2B7FA0;
        --np-heart: #B3423A;
        --np-heart-soft: #F8E5E3;
        --np-danger: #B3423A;
        --np-danger-soft: #F8E5E3;

        --np-overlay: rgba(6,27,28,0.55); /* badges sitting on photos */
        --np-scrim: rgba(6,27,28,0.45);   /* behind bottom sheets */
        --np-shadow: 0 1px 2px rgba(9,40,42,0.04), 0 6px 18px rgba(9,40,42,0.06);
        --np-shadow-lg: 0 12px 32px rgba(9,40,42,0.16);
        --np-placeholder: linear-gradient(135deg, #E3EFEE, #F6ECD9);
        --np-font-display: 'Newsreader', 'Noto Serif Ethiopic', Georgia, serif;
        --np-font-body: 'Manrope', 'Noto Sans Ethiopic', system-ui, sans-serif;
    }

    @media (prefers-color-scheme: dark) {
        :root:not([data-theme="light"]) {
            color-scheme: dark;
            --np-bg: #061B1C;
            --np-surface: #0C2627;
            --np-surface-2: #12302F;
            --np-border: #1C3B3B;
            --np-border-strong: #29504F;
            --np-text: #EEF3F1;
            --np-text-muted: #A3B5B3;
            --np-text-faint: #6C8584;
            --np-primary: #D4A85E;
            --np-primary-press: #C29550;
            --np-on-primary: #061B1C;
            --np-primary-soft: rgba(212,168,94,0.12);
            --np-primary-text: #E0BD7E;
            --np-accent: #D4A85E;
            --np-accent-soft: rgba(212,168,94,0.14);
            --np-accent-text: #E0BD7E;
            --np-on-accent: #061B1C;
            --np-hero: #0E4446;
            --np-hero-ink: #061B1C;
            --np-on-hero: #FFFFFF;
            --np-on-hero-muted: rgba(255,255,255,0.72);
            --np-hero-accent: #D4A85E;
            --np-hero-fill: rgba(255,255,255,0.08);
            --np-progress: #D4A85E;
            --np-success: #5CC496;
            --np-success-soft: rgba(92,196,150,0.14);
            --np-flame: #E9A35A;
            --np-gem: #6CC5D9;
            --np-heart: #E8847A;
            --np-heart-soft: rgba(232,132,122,0.14);
            --np-danger: #E8847A;
            --np-danger-soft: rgba(232,132,122,0.14);
            --np-overlay: rgba(3,14,15,0.6);
            --np-scrim: rgba(0,0,0,0.65);
            --np-shadow: none;
            --np-shadow-lg: 0 16px 40px rgba(0,0,0,0.55);
            --np-placeholder: linear-gradient(135deg, #12302F, #173836);
        }
    }
    :root[data-theme="dark"] {
        color-scheme: dark;
        --np-bg: #061B1C;
        --np-surface: #0C2627;
        --np-surface-2: #12302F;
        --np-border: #1C3B3B;
        --np-border-strong: #29504F;
        --np-text: #EEF3F1;
        --np-text-muted: #A3B5B3;
        --np-text-faint: #6C8584;
        --np-primary: #D4A85E;
        --np-primary-press: #C29550;
        --np-on-primary: #061B1C;
        --np-primary-soft: rgba(212,168,94,0.12);
        --np-primary-text: #E0BD7E;
        --np-accent: #D4A85E;
        --np-accent-soft: rgba(212,168,94,0.14);
        --np-accent-text: #E0BD7E;
        --np-on-accent: #061B1C;
        --np-hero: #0E4446;
        --np-hero-ink: #061B1C;
        --np-on-hero: #FFFFFF;
        --np-on-hero-muted: rgba(255,255,255,0.72);
        --np-hero-accent: #D4A85E;
        --np-hero-fill: rgba(255,255,255,0.08);
        --np-progress: #D4A85E;
        --np-success: #5CC496;
        --np-success-soft: rgba(92,196,150,0.14);
        --np-flame: #E9A35A;
        --np-gem: #6CC5D9;
        --np-heart: #E8847A;
        --np-heart-soft: rgba(232,132,122,0.14);
        --np-danger: #E8847A;
        --np-danger-soft: rgba(232,132,122,0.14);
        --np-overlay: rgba(3,14,15,0.6);
        --np-scrim: rgba(0,0,0,0.65);
        --np-shadow: none;
        --np-shadow-lg: 0 16px 40px rgba(0,0,0,0.55);
        --np-placeholder: linear-gradient(135deg, #12302F, #173836);
    }

    /* Pop-up messages from the team (partials.noor-popups). */
    .noor-popup-scrim { position: fixed; inset: 0; z-index: 120; background: rgba(3,14,15,0.6); display: flex; align-items: center; justify-content: center; padding: 24px; }
    .noor-popup { width: 100%; max-width: 420px; max-height: 85vh; overflow-y: auto; border-radius: 24px; background: var(--np-surface); border: 1px solid var(--np-border); box-shadow: var(--np-shadow-lg); animation: noor-popup-in .24s cubic-bezier(.34,1.56,.64,1); }
    .noor-popup-top { background: var(--np-hero); display: flex; justify-content: center; padding: 24px 0 20px; }
    .noor-popup-image { display: block; width: 100%; aspect-ratio: 16 / 9; object-fit: cover; background: var(--np-surface-2); }
    .noor-popup-body { padding: 22px 22px 16px; display: flex; flex-direction: column; gap: 10px; text-align: center; }
    .noor-popup-body h2 { margin: 0; font-size: 22px; line-height: 1.25; }
    .noor-popup-body p { margin: 0; font-size: 15px; line-height: 1.55; color: var(--np-text-muted); white-space: pre-line; }
    @keyframes noor-popup-in { from { opacity: 0; transform: scale(.92); } to { opacity: 1; transform: scale(1); } }

    /* The like heart: a small "pop" when it fills. */
    .noor-like-btn { height: 40px; padding: 0 14px; border-radius: 12px; border: none; background: var(--np-surface-2); color: var(--np-text); display: flex; align-items: center; gap: 8px; font: inherit; font-size: 14px; font-weight: 700; cursor: pointer; transition: background .15s, color .15s, transform .1s; -webkit-tap-highlight-color: transparent; }
    .noor-like-btn:active { transform: scale(.94); }
    .noor-like-btn.liked { background: var(--np-heart-soft); color: var(--np-heart); }
    .noor-like-pop { animation: noor-like-pop .35s cubic-bezier(.34,1.56,.64,1); }
    @keyframes noor-like-pop { 0% { transform: scale(.6); } 60% { transform: scale(1.25); } 100% { transform: scale(1); } }

    .noor-sr-only { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0; }

    /* The wordmark (partials.rihla-logo): teal on light pages, ivory in dark mode and on teal panels. */
    .rihla-wordmark { position: relative; }
    .rihla-wordmark img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: contain; }
    .rihla-wordmark .rihla-wordmark-light, .rihla-wordmark.on-hero .rihla-wordmark-dark { display: none; }
    .rihla-wordmark.on-hero .rihla-wordmark-light { display: block; }
    :root[data-theme="dark"] .rihla-wordmark .rihla-wordmark-dark { display: none; }
    :root[data-theme="dark"] .rihla-wordmark .rihla-wordmark-light { display: block; }
    @media (prefers-color-scheme: dark) {
        :root:not([data-theme="light"]) .rihla-wordmark .rihla-wordmark-dark { display: none; }
        :root:not([data-theme="light"]) .rihla-wordmark .rihla-wordmark-light { display: block; }
    }

    /* Don't let the browser blow up text sizes on its own (Android text scaling, iPhone landscape). */
    html { -webkit-text-size-adjust: 100%; text-size-adjust: 100%; }

    body.noor {
        margin: 0;
        background: var(--np-bg);
        color: var(--np-text);
        font-family: var(--np-font-body);
        -webkit-font-smoothing: antialiased;
        -webkit-tap-highlight-color: transparent;
    }
    /* :where() keeps this at zero specificity so button classes on links (.noor-btn-primary) win. */
    .noor :where(a) { color: inherit; text-decoration: none; }
    .noor button { font-family: inherit; }
    .noor [x-cloak] { display: none !important; }
    .noor :focus-visible { outline: 2px solid var(--np-primary); outline-offset: 2px; }

    .noor-display {
        /* Serif headings; Ge'ez (Amharic, Tigrinya) falls through to Noto Serif Ethiopic. */
        font-family: var(--np-font-display);
        font-weight: 600;
        letter-spacing: -0.2px;
    }
    .noor-arabic {
        font-family: 'Amiri', serif;
        font-size: 27px;
        line-height: 1.9;
    }

    /* The basic surface: a white (or dark green) card with a hairline border. */
    .noor-card {
        background: var(--np-surface);
        border: 1px solid var(--np-border);
        box-shadow: var(--np-shadow);
    }
/*
     * Navy header panel that starts every main screen; the first card after it
     * overlaps it by ~56px (margin-bottom pulls the next element up; the panel
     * stays unpositioned so the card paints on top).
     */
    .noor-hero-panel {
        margin: -20px -20px -74px;
        padding: calc(20px + env(safe-area-inset-top)) 20px 76px;
        background: var(--np-hero);
        color: var(--np-on-hero);
        border-radius: 0 0 28px 28px;
        display: flex;
        flex-direction: column;
        gap: 18px;
    }
    .noor-hero-panel.flat { margin-bottom: 0; padding-bottom: 24px; }
    .noor-hero-panel.joined { margin-bottom: 0; padding-bottom: 0; border-radius: 0; } /* continues into a navy "Cover banner" block */
    .noor-eyebrow { font-size: 13px; font-weight: 800; letter-spacing: 1px; text-transform: uppercase; color: var(--np-primary-text); }
    .noor-hero-panel .noor-eyebrow { color: var(--np-hero-accent); }
    .noor-hero-sub { font-size: 15px; line-height: 1.45; color: var(--np-on-hero-muted); margin: 0; }
    /* Round icon button / chip on the teal panel (back, search, settings, streak). */
    .noor-hero-btn {
        width: 44px; height: 44px; flex-shrink: 0; border-radius: 12px; border: none;
        background: var(--np-hero-fill); color: var(--np-on-hero);
        display: flex; align-items: center; justify-content: center; cursor: pointer;
    }
    /* Back button that stays pinned top-left while reading a long lesson, guide or page. */
    .noor-float-back {
        position: fixed; z-index: 50;
        top: calc(20px + env(safe-area-inset-top)); left: max(20px, calc(50% - 220px));
        background: var(--np-hero); border: 1px solid rgba(255,255,255,0.14); box-shadow: var(--np-shadow-lg);
    }
    .noor-float-back-spacer { width: 44px; height: 44px; flex-shrink: 0; }
    .noor-hero-chip {
        display: flex; align-items: center; gap: 6px; height: 36px; padding: 0 12px; border-radius: 999px;
        background: var(--np-hero-fill); color: var(--np-on-hero); font-size: 14px; font-weight: 700;
    }
    .noor-hero-chip svg { color: var(--np-hero-accent); }
    .noor-hero-panel .noor-progress-track { background: rgba(255,255,255,0.16); }
    .noor-hero-panel .noor-progress-fill { background: var(--np-hero-accent); }

    /* A navy feature card (e.g. "log in to track your journey"). */
    .noor-hero {
        background: var(--np-hero);
        color: var(--np-on-hero);
        border: none;
    }
    /* Small square icon tile used in list rows. */
    .noor-icon-tile {
        width: 44px; height: 44px; flex-shrink: 0;
        border-radius: 14px;
        background: var(--np-primary-soft);
        color: var(--np-primary-text);
        display: flex; align-items: center; justify-content: center;
    }

    .noor-chip {
        display: flex;
        align-items: center;
        gap: 6px;
        height: 34px;
        padding: 0 12px;
        border-radius: 999px;
        font-weight: 700;
        font-size: 14px;
    }

    .noor-input-row {
        display: flex;
        align-items: center;
        gap: 10px;
        height: 52px;
        padding: 0 14px;
        border-radius: 12px;
        background: var(--np-surface);
        border: 1px solid var(--np-border-strong);
        color: var(--np-text-muted);
    }
    .noor-input-row:focus-within { border-color: var(--np-primary); }
    .noor-input-row input {
        flex-grow: 1;
        min-width: 0;
        height: 100%;
        border: none;
        outline: none;
        background: transparent;
        color: var(--np-text);
        font-family: inherit;
        font-size: 16px;
    }
    .noor-input-row input::placeholder { color: var(--np-text-faint); }
    .noor-input-row input:focus-visible { outline: none; } /* the row shows focus instead */
    .noor-input-row input::-webkit-search-cancel-button { -webkit-appearance: none; display: none; }

    .noor-btn-primary {
        height: 52px;
        border: none;
        border-radius: 12px;
        background: var(--np-primary);
        color: var(--np-on-primary);
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        font-weight: 700;
        font-size: 16px;
        cursor: pointer;
        width: 100%;
        transition: transform .12s ease, background-color .12s ease;
    }
    .noor-btn-primary:active { transform: scale(0.98); background: var(--np-primary-press); }
    .noor-btn-primary:disabled { opacity: .5; cursor: default; }
    .noor-btn-primary:disabled:active { transform: none; background: var(--np-primary); }

    .noor-btn-secondary {
        height: 52px;
        border-radius: 12px;
        border: 1px solid var(--np-border-strong);
        background: var(--np-surface);
        color: var(--np-text);
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        font-weight: 700;
        font-size: 15px;
        cursor: pointer;
        width: 100%;
        transition: transform .12s ease;
    }
    .noor-btn-secondary:active { transform: scale(0.98); }

    /* The light button that sits on the green .noor-hero card. */
    .noor-btn-on-hero {
        height: 48px;
        border: none;
        border-radius: 12px;
        background: var(--np-on-hero);
        color: var(--np-hero-ink);
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        font-weight: 700;
        font-size: 15px;
        cursor: pointer;
        width: 100%;
        transition: transform .12s ease;
    }
    .noor-btn-on-hero:active { transform: scale(0.98); }

    .noor-progress-track {
        height: 8px;
        border-radius: 999px;
        background: var(--np-surface-2);
        overflow: hidden;
    }
    .noor-progress-track.thin { height: 6px; }
    .noor-progress-fill {
        height: 100%;
        border-radius: 999px;
        background: var(--np-progress);
        transition: width .4s ease;
    }
    .noor-hero .noor-progress-track { background: rgba(255,255,255,0.18); }
    .noor-hero .noor-progress-fill { background: var(--np-accent); }

    /* Floating bottom navigation: 74px, 12px side inset, active tab is a filled pill. */
    .noor-bottom-nav {
        position: fixed;
        left: 12px;
        right: 12px;
        bottom: calc(16px + env(safe-area-inset-bottom));
        max-width: 456px;
        margin: 0 auto;
        height: 74px;
        box-sizing: border-box;
        padding: 8px;
        border-radius: 24px;
        display: flex;
        gap: 2px;
        z-index: 40;
        background: var(--np-surface);
        border: 1px solid var(--np-border);
        box-shadow: var(--np-shadow-lg);
    }
    .noor-nav-item {
        flex: 1 1 0;
        min-width: 0;
        height: 58px;
        border-radius: 16px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 3px;
        font-size: 12.5px;
        font-weight: 600;
        color: var(--np-text-muted);
        transition: background-color .15s ease, color .15s ease;
    }
    .noor-nav-item span { max-width: 100%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .noor-nav-item.active { background: var(--np-primary); color: var(--np-on-primary); font-weight: 700; }

    .noor-fab {
        position: fixed;
        right: 20px;
        bottom: calc(104px + env(safe-area-inset-bottom));
        width: 56px;
        height: 56px;
        border-radius: 18px;
        background: var(--np-primary);
        color: var(--np-on-primary);
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: var(--np-shadow-lg);
        border: none;
        cursor: pointer;
        z-index: 45;
    }

    .noor-scrollbar-none::-webkit-scrollbar { display: none; }
    .noor-scrollbar-none { scrollbar-width: none; }

    /* A stable flex-row class: keeping display:flex in a CSS class (rather
       than only as an inline style) means Alpine's x-show — which toggles
       display via the element's inline style — always restores to this
       class's flex instead of falling back to block. */
    .noor-hscroll {
        display: flex;
        gap: 12px;
        overflow-x: auto;
        padding-bottom: 6px;
    }
    .noor-hscroll > * { flex-shrink: 0; }

    /* Same reasoning as .noor-hscroll: keeping display:flex in a class (not
       only an inline style) survives Alpine's x-show display toggling. */
    .noor-vstack {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    /* For small badges whose content (a dot, a checkmark) must stay
       centered — x-show + x-cloak on an element with an inline
       display:flex can lose that flex on show, leaving the content
       stuck top-left instead of centered. */
    .noor-center {
        display: flex;
        align-items: center;
        justify-content: center;
    }

    /* Bottom-sheet picker (partials/noor-picker). */
    .noor-picker-trigger {
        width: 100%; min-height: 52px; box-sizing: border-box; padding: 0 16px;
        display: flex; align-items: center; gap: 10px;
        border-radius: 12px; border: 1px solid var(--np-border-strong);
        background: var(--np-surface); color: var(--np-text); font-family: inherit; font-size: 16px; font-weight: 600;
        text-align: left; cursor: pointer;
    }
    .noor-picker-trigger.compact { width: auto; min-height: 40px; padding: 0 12px; border-radius: 14px; font-size: 14px; font-weight: 700; }
    .noor-picker-value { flex-grow: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .noor-picker-value.placeholder { color: var(--np-text-faint); font-weight: 500; }
    .noor-sheet-layer { position: fixed; inset: 0; z-index: 90; display: flex; align-items: flex-end; justify-content: center; }
    .noor-sheet-backdrop { position: absolute; inset: 0; background: var(--np-scrim); }
    .noor-sheet {
        position: relative; width: 100%; max-width: 480px; max-height: 78vh; box-sizing: border-box;
        padding: 10px 18px calc(18px + env(safe-area-inset-bottom)); border-radius: 24px 24px 0 0;
        background: var(--np-surface); border: 1px solid var(--np-border); border-bottom: none;
        box-shadow: var(--np-shadow-lg);
        display: flex; flex-direction: column; gap: 14px; color: var(--np-text);
    }
    .noor-sheet-enter { transition: transform 0.25s cubic-bezier(.2,.8,.2,1), opacity 0.2s ease; }
    .noor-sheet-from { transform: translateY(100%); opacity: 0.6; }
    .noor-sheet-handle { width: 40px; height: 5px; border-radius: 999px; background: var(--np-border-strong); margin: 0 auto; flex-shrink: 0; }
    .noor-sheet-close { width: 36px; height: 36px; border-radius: 12px; border: none; background: var(--np-surface-2); color: var(--np-text); display: flex; align-items: center; justify-content: center; cursor: pointer; padding: 0; }
    .noor-sheet-list { overflow-y: auto; display: flex; flex-direction: column; gap: 4px; margin: 0 -6px; padding: 0 6px; overscroll-behavior: contain; }
    .noor-sheet-option {
        min-height: 52px; padding: 0 14px; border-radius: 14px; border: 1px solid transparent;
        background: transparent; color: var(--np-text); font-family: inherit; font-size: 16px; font-weight: 600;
        display: flex; align-items: center; justify-content: space-between; gap: 12px; text-align: left; cursor: pointer; flex-shrink: 0;
    }
    .noor-sheet-option:hover { background: var(--np-surface-2); }
    .noor-sheet-option.selected { background: var(--np-primary-soft); border-color: var(--np-primary); color: var(--np-primary-text); }

    /* Tickable row (Daily prayers / habits): a square checkbox and a label. */
    .noor-check-row {
        display: flex; align-items: center; gap: 14px; width: 100%; min-height: 56px; box-sizing: border-box;
        padding: 8px 0; border: none; border-bottom: 1px solid var(--np-border); background: transparent;
        color: var(--np-text); text-align: left; cursor: pointer;
    }
    .noor :where(.noor-card) > :last-child .noor-check-row, .noor :where(.noor-card) > .noor-check-row:last-child { border-bottom: none; }
    .noor-checkbox {
        width: 26px; height: 26px; flex-shrink: 0; box-sizing: border-box; border-radius: 8px;
        border: 2px solid var(--np-border-strong); color: transparent;
        display: flex; align-items: center; justify-content: center; transition: background-color .15s ease;
    }
    .noor-checkbox.checked { background: var(--np-primary); border-color: var(--np-primary); color: var(--np-on-primary); }

    /* Quiz / sign-up choice row: letter, text, check circle. Selected = 2px primary border + tint. */
    .noor-option {
        display: flex; align-items: center; gap: 12px; width: 100%; min-height: 62px; box-sizing: border-box;
        padding: 12px 14px; border-radius: 12px; border: 1px solid var(--np-border); background: var(--np-surface);
        box-shadow: var(--np-shadow); color: var(--np-text); font-family: inherit; font-size: 16px; font-weight: 600;
        line-height: 1.4; text-align: left; overflow-wrap: anywhere; cursor: pointer;
    }
    .noor-option-letter {
        width: 32px; height: 32px; flex-shrink: 0; border-radius: 8px; background: var(--np-surface-2);
        color: var(--np-text-muted); font-size: 14px; font-weight: 800; display: flex; align-items: center; justify-content: center;
    }
    .noor-option-mark {
        width: 24px; height: 24px; flex-shrink: 0; border-radius: 50%; display: flex; align-items: center; justify-content: center;
    }
    .noor-option.selected { border: 2px solid var(--np-primary); background: var(--np-primary-soft); padding: 11px 13px; }
    .noor-option.selected .noor-option-letter { background: var(--np-primary); color: var(--np-on-primary); }
    .noor-option.selected .noor-option-mark { background: var(--np-primary); color: var(--np-on-primary); }
    .noor-option.correct { border: 2px solid var(--np-success); background: var(--np-success-soft); padding: 11px 13px; }
    .noor-option.correct .noor-option-letter, .noor-option.correct .noor-option-mark { background: var(--np-success); color: #fff; }
    .noor-option.wrong { border: 2px solid var(--np-danger); background: var(--np-danger-soft); padding: 11px 13px; }
    .noor-option.wrong .noor-option-letter, .noor-option.wrong .noor-option-mark { background: var(--np-danger); color: #fff; }
    .noor-option.muted { opacity: 0.6; }

    /* Quiz: pick the picture (2-column tiles), put in order (word chips), match pairs. */
    .noor-pic-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
    .noor-pic { display: flex; flex-direction: column; gap: 8px; padding: 6px; border-radius: 16px; border: 1px solid var(--np-border); background: var(--np-surface); box-shadow: var(--np-shadow); color: var(--np-text); font: inherit; font-weight: 700; font-size: 14px; cursor: pointer; }
    .noor-pic img { width: 100%; aspect-ratio: 1; object-fit: cover; border-radius: 12px; display: block; background: var(--np-surface-2); }
    .noor-pic span { padding: 0 4px 4px; }
    .noor-pic.selected { border: 3px solid var(--np-primary); padding: 4px; }
    .noor-pic.correct { border: 3px solid var(--np-success); padding: 4px; background: var(--np-success-soft); }
    .noor-pic.wrong { border: 3px solid var(--np-danger); padding: 4px; background: var(--np-danger-soft); }
    .noor-pic.muted { opacity: 0.5; }
    .noor-chip-btn { min-height: 44px; padding: 8px 16px; border-radius: 12px; border: 1px solid var(--np-border); border-bottom-width: 3px; background: var(--np-surface); color: var(--np-text); font: inherit; font-size: 15px; font-weight: 700; cursor: pointer; }
    .noor-match { display: flex; align-items: center; gap: 8px; min-height: 52px; width: 100%; box-sizing: border-box; padding: 8px 10px; border-radius: 12px; border: 1px solid var(--np-border); background: var(--np-surface); color: var(--np-text); font: inherit; font-size: 15px; font-weight: 700; text-align: left; overflow-wrap: anywhere; cursor: pointer; }
    .noor-match-num { flex-shrink: 0; width: 24px; height: 24px; border-radius: 50%; display: grid; place-items: center; font-size: 12px; font-weight: 800; background: var(--np-surface-2); color: var(--np-text-muted); }
    .noor-match.selected { border: 2px solid var(--np-primary); background: var(--np-primary-soft); padding: 7px 9px; }
    .noor-match.paired { border-color: var(--np-accent); background: var(--np-accent-soft); }
    .noor-match.paired .noor-match-num, .noor-match.selected .noor-match-num { background: var(--np-primary); color: var(--np-on-primary); }
    .noor-match.correct { border: 2px solid var(--np-success); background: var(--np-success-soft); padding: 7px 9px; }
    .noor-match.wrong { border: 2px solid var(--np-danger); background: var(--np-danger-soft); padding: 7px 9px; }

    /* Correct / Not quite sheet that rises from the bottom of the quiz. */
    .noor-quiz-sheet {
        position: fixed; left: 0; right: 0; bottom: 0; z-index: 60; max-width: 480px; margin: 0 auto; box-sizing: border-box;
        padding: 20px 20px calc(20px + env(safe-area-inset-bottom)); border-radius: 24px 24px 0 0;
        background: var(--np-surface); border-top: 3px solid var(--np-success); box-shadow: var(--np-shadow-lg);
        display: flex; flex-direction: column; gap: 16px; animation: noorSheetUp .28s cubic-bezier(.2,.8,.2,1);
    }
    .noor-quiz-sheet.wrong { border-top-color: var(--np-danger); }
    .noor-quiz-sheet-icon {
        width: 36px; height: 36px; flex-shrink: 0; border-radius: 50%; display: flex; align-items: center; justify-content: center;
        background: var(--np-success-soft); color: var(--np-success);
    }
    .noor-quiz-sheet.wrong .noor-quiz-sheet-icon { background: var(--np-danger-soft); color: var(--np-danger); }
    .noor-quiz-sheet.correct .noor-display { color: var(--np-success); }
    .noor-quiz-sheet.wrong .noor-display { color: var(--np-danger); }
    @keyframes noorSheetUp { from { transform: translateY(100%); } to { transform: translateY(0); } }

    /* Ask Rihla chat (partials/noor-chat). */
    .noor-chat-fab {
        position: fixed; right: max(16px, calc(50% - 224px)); bottom: calc(104px + env(safe-area-inset-bottom)); z-index: 45;
        width: 58px; height: 58px; border-radius: 50%; border: none; cursor: pointer;
        background: var(--np-primary); color: var(--np-on-primary); box-shadow: var(--np-shadow-lg);
        display: flex; align-items: center; justify-content: center;
    }
    .noor-chat-fab.raised { bottom: calc(176px + env(safe-area-inset-bottom)); }
    .noor-chat-fab:active { transform: scale(0.95); }
    .noor-chat-fab-dot {
        position: absolute; top: 2px; right: 2px; width: 18px; height: 18px; border-radius: 50%;
        background: var(--np-accent); color: #061B1C; border: 2px solid var(--np-bg);
        display: flex; align-items: center; justify-content: center;
    }
    .noor-chat {
        position: fixed; inset: 0; z-index: 90; max-width: 480px; margin: 0 auto;
        background: var(--np-bg); display: flex; flex-direction: column;
    }
    .noor-chat-head {
        display: flex; align-items: center; gap: 10px; padding: calc(14px + env(safe-area-inset-top)) 16px 16px;
        background: var(--np-hero); color: var(--np-on-hero); border-radius: 0 0 24px 24px; flex-shrink: 0;
    }
    .noor-chat-avatar {
        width: 40px; height: 40px; flex-shrink: 0; border-radius: 50%;
        background: var(--np-hero-accent); color: #061B1C; display: flex; align-items: center; justify-content: center;
    }
    .noor-chat-body {
        flex-grow: 1; overflow-y: auto; overscroll-behavior: contain; padding: 18px 16px 8px;
        display: flex; flex-direction: column; gap: 14px;
    }
    .noor-chat-row { display: flex; justify-content: flex-start; padding-left: 0; }
    .noor-chat-row:not(.me)::before {
        content: ''; width: 32px; height: 32px; flex-shrink: 0; margin-right: 10px; border-radius: 50%;
        background: var(--np-accent-soft) url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 48 48'%3E%3Cpath d='M27.6 3.2a5.4 5.4 0 1 0 0 9.6 4.4 4.4 0 1 1 0-9.6z' fill='%23C59A3F'/%3E%3Cpath d='M11 45V26a13 13 0 0 1 26 0v19' fill='none' stroke='%23C59A3F' stroke-width='4' stroke-linecap='round'/%3E%3C/svg%3E") center / 18px no-repeat;
    }
    .noor-chat-row.me { justify-content: flex-end; }
    .noor-chat-bubble {
        max-width: 85%; align-self: flex-start; box-sizing: border-box; padding: 11px 14px;
        border-radius: 4px 16px 16px 16px; background: var(--np-surface); border: 1px solid var(--np-border);
        font-size: 15px; line-height: 1.5; color: var(--np-text); overflow-wrap: anywhere;
    }
    .noor-chat-bubble.me {
        border-radius: 16px 4px 16px 16px; background: var(--np-primary); color: var(--np-on-primary); border-color: transparent;
    }
    .noor-chat-result { border-radius: 14px; padding: 12px; display: flex; flex-direction: column; gap: 6px; }
    .noor-chat-typing { display: flex; gap: 5px; padding: 14px 16px; }
    .noor-chat-typing span { width: 7px; height: 7px; border-radius: 50%; background: var(--np-text-faint); animation: noorTyping 1s infinite ease-in-out; }
    .noor-chat-typing span:nth-child(2) { animation-delay: .15s; }
    .noor-chat-typing span:nth-child(3) { animation-delay: .3s; }
    @keyframes noorTyping { 0%, 80%, 100% { opacity: .3; transform: translateY(0); } 40% { opacity: 1; transform: translateY(-3px); } }
    .noor-chat-note { margin: 0; padding: 4px 20px 8px; font-size: 12.5px; line-height: 1.4; color: var(--np-text-faint); text-align: center; flex-shrink: 0; }
    .noor-chat-input {
        display: flex; gap: 8px; align-items: center; flex-shrink: 0; margin: 0;
        padding: 10px 12px calc(10px + env(safe-area-inset-bottom)); background: var(--np-surface); border-top: 1px solid var(--np-border);
    }
    .noor-chat-input input {
        flex-grow: 1; min-width: 0; height: 48px; box-sizing: border-box; padding: 0 16px; border-radius: 999px;
        border: 1px solid var(--np-border-strong); background: var(--np-bg); color: var(--np-text); font-family: inherit; font-size: 16px; outline: none;
    }
    .noor-chat-input input:focus { border-color: var(--np-primary); }
    .noor-chat-input input:focus-visible { outline: none; }
    .noor-chat-input button {
        width: 48px; height: 48px; flex-shrink: 0; border-radius: 50%; border: none; cursor: pointer;
        background: var(--np-primary); color: var(--np-on-primary); display: flex; align-items: center; justify-content: center;
    }
    .noor-chat-input button:disabled { opacity: .45; cursor: default; }

    /* Guest language switch (partials/noor-language-switch). */
    .noor-lang-switch { background: var(--np-surface); border: 1px solid var(--np-border); }
    .noor-lang-switch button { background: transparent; color: var(--np-text-muted); }
    .noor-lang-switch button.active { background: var(--np-primary); color: var(--np-on-primary); }
    .noor-hero-panel .noor-lang-switch { background: var(--np-hero-fill); border-color: transparent; }
    .noor-hero-panel .noor-lang-switch button { color: var(--np-on-hero-muted); }
    .noor-hero-panel .noor-lang-switch button.active { background: var(--np-hero-accent); color: #061B1C; }

    /* Search: highlighted words in results, and the block a result opens on. */
    .noor-search-snippet { font-size: 14px; line-height: 1.55; color: var(--np-text-muted); display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; }
    .noor mark { background: var(--np-accent-soft); color: var(--np-text); border-radius: 4px; padding: 0 2px; }
    @keyframes noorReveal { 0%, 60% { background: var(--np-accent-soft); } 100% { background: transparent; } }
    .noor-reveal { border-radius: 12px; animation: noorReveal 2.4s ease-out; }

    /* On/off switch (e.g. Daily reminder). */
    .noor-switch { position: relative; width: 50px; height: 30px; flex-shrink: 0; padding: 0; border: 0; border-radius: 999px; background: var(--np-border-strong); cursor: pointer; transition: background 0.2s; }
    .noor-switch span { position: absolute; top: 3px; left: 3px; width: 24px; height: 24px; border-radius: 50%; background: var(--np-surface); box-shadow: 0 1px 3px rgba(0, 0, 0, 0.25); transition: transform 0.2s; }
    .noor-switch[aria-checked="true"] { background: var(--np-primary); }
    .noor-switch[aria-checked="true"] span { transform: translateX(20px); }
    .noor-switch:disabled { opacity: 0.5; cursor: default; }

    .noor-btn-primary.noor-btn-danger { background: var(--np-danger); color: #fff; }
    .noor-btn-primary.noor-btn-danger:disabled { opacity: 0.45; }

    .noor-btn-telegram { background: var(--np-telegram); color: #fff; }

    /* Journey map: the slim progress bar that stays at the top once the big header scrolls away. */
    .noor-journey-bar {
        position: fixed; top: 0; left: 50%; transform: translateX(-50%); z-index: 42;
        width: 100%; max-width: 480px; box-sizing: border-box; display: flex; align-items: center; gap: 12px;
        padding: calc(10px + env(safe-area-inset-top)) 16px 12px; border-radius: 0 0 20px 20px;
        background: var(--np-hero); color: var(--np-on-hero); box-shadow: 0 8px 24px rgba(6,27,28, 0.25);
    }

    /* Lesson media: photos keep their shape (diagrams aren't cropped); tap one to see it full screen. */
    .noor-photo { width: 100%; height: auto; max-height: 72vh; object-fit: contain; border-radius: 16px; display: block; background: var(--np-surface); cursor: zoom-in; }
    .noor-zoom { position: fixed; inset: 0; z-index: 100; background: rgba(0, 0, 0, 0.92); display: flex; flex-direction: column; }
    .noor-zoom-track { flex-grow: 1; display: flex; overflow-x: auto; scroll-snap-type: x mandatory; scrollbar-width: none; }
    .noor-zoom-track::-webkit-scrollbar { display: none; }
    .noor-zoom-track figure { margin: 0; flex: 0 0 100%; scroll-snap-align: center; display: flex; align-items: center; justify-content: center; padding: 56px 8px 40px; box-sizing: border-box; touch-action: pinch-zoom pan-x; }
    .noor-zoom-track img { max-width: 100%; max-height: 100%; object-fit: contain; border-radius: 8px; }
    .noor-zoom-close { position: absolute; top: max(12px, env(safe-area-inset-top)); right: 12px; z-index: 1; width: 44px; height: 44px; border-radius: 50%; border: 0; display: grid; place-items: center; background: rgba(255, 255, 255, 0.14); color: #fff; cursor: pointer; }
    .noor-video { width: 100%; max-height: 72vh; border-radius: 16px; background: #000; display: block; }
    .noor-gallery { display: flex; gap: 10px; overflow-x: auto; scroll-snap-type: x mandatory; margin: 0 -22px; padding: 0 22px; scrollbar-width: none; }
    .noor-gallery::-webkit-scrollbar { display: none; }
    .noor-gallery img { flex: 0 0 84%; height: 240px; object-fit: cover; border-radius: 16px; scroll-snap-align: center; cursor: zoom-in; background: var(--np-surface); }

    /* Lesson audio: a big play button, a progress bar you can tap, and speed (0.75× for memorising). */
    .noor-audio { display: flex; align-items: center; gap: 14px; padding: 14px 16px; border-radius: 16px; background: var(--np-surface); border: 1px solid var(--np-border); }
    .noor-audio-btn { flex-shrink: 0; width: 52px; height: 52px; border-radius: 50%; border: 0; display: grid; place-items: center; background: var(--np-primary); color: var(--np-on-primary); cursor: pointer; }
    .noor-audio-bar { position: relative; height: 6px; border-radius: 999px; background: var(--np-surface-2); cursor: pointer; }
    .noor-audio-bar::before { content: ''; position: absolute; inset: -10px 0; } /* a bigger target for thumbs */
    .noor-audio-bar span { position: absolute; left: 0; top: 0; bottom: 0; border-radius: 999px; background: var(--np-accent); }
    .noor-rate-btn { height: 30px; min-width: 46px; padding: 0 8px; border-radius: 999px; border: 1px solid var(--np-border); background: transparent; color: var(--np-text); font-size: 13px; font-weight: 800; cursor: pointer; }
    .noor-listen-btn { display: inline-flex; align-items: center; gap: 8px; height: 40px; padding: 0 16px; border-radius: 999px; border: 0; background: var(--np-primary-soft); color: var(--np-primary-text); font-size: 14px; font-weight: 800; cursor: pointer; }

    /* PDF / document download card. */
    .noor-file { display: flex; align-items: center; gap: 14px; padding: 14px 16px; border-radius: 16px; color: var(--np-text); text-decoration: none; }
    .noor-file-icon { flex-shrink: 0; width: 44px; height: 44px; border-radius: 12px; display: grid; place-items: center; background: var(--np-primary-soft); color: var(--np-primary-text); }

    /* Flip cards: swipe sideways, tap one to turn it over. */
    .noor-flip-track { display: flex; gap: 12px; overflow-x: auto; scroll-snap-type: x mandatory; margin: 0 -22px; padding: 4px 22px 8px; scrollbar-width: none; }
    .noor-flip-track::-webkit-scrollbar { display: none; }
    .noor-flip { flex: 0 0 76%; height: 168px; padding: 0; border: 0; background: none; perspective: 900px; scroll-snap-align: center; cursor: pointer; font: inherit; color: inherit; }
    .noor-flip-inner { position: relative; display: block; width: 100%; height: 100%; transition: transform 0.45s ease; transform-style: preserve-3d; }
    .noor-flip.is-flipped .noor-flip-inner { transform: rotateY(180deg); }
    .noor-flip-face { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; padding: 18px; border-radius: 18px; backface-visibility: hidden; -webkit-backface-visibility: hidden; text-align: center; font-size: 20px; font-weight: 700; line-height: 1.35; background: var(--np-hero); color: var(--np-on-hero); box-sizing: border-box; }
    .noor-flip-back { transform: rotateY(180deg); background: var(--np-surface); color: var(--np-text); border: 2px solid var(--np-accent); font-weight: 600; font-size: 17px; }
    @media (prefers-reduced-motion: reduce) { .noor-flip-inner { transition: none; } }

    /* Questions & answers (and audio transcripts): tap to open. */
    .noor-faq { border-radius: 14px; background: var(--np-surface); border: 1px solid var(--np-border); }
    .noor-faq summary { list-style: none; display: flex; align-items: center; gap: 10px; justify-content: space-between; padding: 14px 16px; font-weight: 700; font-size: 16px; cursor: pointer; }
    .noor-faq summary::-webkit-details-marker { display: none; }
    .noor-faq summary svg { flex-shrink: 0; transition: transform 0.2s; color: var(--np-text-muted); }
    .noor-faq[open] summary svg { transform: rotate(180deg); }
    .noor-faq p { margin: 0; padding: 0 16px 16px; font-size: 16px; line-height: 1.65; color: var(--np-text-muted); }

    .noor-zoom-count { position: absolute; bottom: max(14px, env(safe-area-inset-bottom)); left: 0; right: 0; text-align: center; color: rgba(255, 255, 255, 0.8); font-size: 14px; font-weight: 700; }

    /* Daily: the five prayers in one row of tiles. */
    .noor-prayer-row { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 6px; padding-top: 12px; }
    .noor-prayer-tile {
        min-height: 88px; box-sizing: border-box; padding: 10px 2px; border-radius: 14px;
        border: 1px solid var(--np-border); background: var(--np-surface-2); color: var(--np-text);
        display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 8px;
        font-family: inherit; cursor: pointer; transition: background-color .15s ease, border-color .15s ease;
    }
    .noor-prayer-tile:disabled { cursor: default; }
    .noor-prayer-check {
        width: 28px; height: 28px; box-sizing: border-box; border-radius: 50%; border: 2px solid var(--np-border-strong);
        color: transparent; display: flex; align-items: center; justify-content: center;
    }
    .noor-prayer-name { font-size: 12.5px; font-weight: 700; line-height: 1.25; text-align: center; overflow-wrap: anywhere; }
    .noor-prayer-tile.done { background: var(--np-primary-soft); border-color: var(--np-primary); }
    .noor-prayer-tile.done .noor-prayer-check { background: var(--np-primary); border-color: var(--np-primary); color: var(--np-on-primary); }

    /* "See all" style link: a small gold pill. */
    .noor-pill-link {
        display: inline-flex; align-items: center; gap: 4px; height: 34px; padding: 0 12px; border-radius: 999px;
        background: var(--np-accent-soft); color: var(--np-accent-text); font-size: 14px; font-weight: 700; flex-shrink: 0;
    }

    /* Segmented control (e.g. the Light / Dark / System theme switch). */
    .noor-segmented { display: flex; gap: 4px; padding: 4px; border-radius: 14px; background: var(--np-surface-2); }
    .noor-segmented button {
        flex: 1 1 0; height: 38px; border: none; border-radius: 10px; background: transparent;
        color: var(--np-text-muted); font-size: 14px; font-weight: 700; cursor: pointer;
        display: flex; align-items: center; justify-content: center; gap: 6px;
    }
    .noor-segmented button[aria-pressed="true"] { background: var(--np-surface); color: var(--np-text); box-shadow: var(--np-shadow); }

    /* Loading feedback — a thin bar at the very top while a page is loading. */
    .noor-topbar {
        position: fixed; top: 0; left: 0; height: 3px; width: 0; z-index: 100;
        background: var(--np-primary);
        opacity: 0; transition: width 0.25s ease, opacity 0.3s ease;
        pointer-events: none;
    }
    .noor-topbar.active { opacity: 1; }
    @keyframes noorSpin { to { transform: rotate(360deg); } }
    .noor-spinner {
        display: inline-block; width: 16px; height: 16px; flex-shrink: 0;
        border: 2.5px solid currentColor; border-right-color: transparent; border-radius: 50%;
        animation: noorSpin 0.7s linear infinite;
    }
    .noor button[aria-busy="true"], .noor a[aria-busy="true"] { opacity: 0.7; cursor: progress; }
    @keyframes noorShimmer { 0% { opacity: 1; } 50% { opacity: 0.55; } 100% { opacity: 1; } }
    .noor .animate-pulse, .noor-skeleton {
        background: var(--np-surface-2) !important;
        animation: noorShimmer 1.4s ease-in-out infinite !important;
    }

    @keyframes noorPulseRing {
        0% { transform: scale(0.85); opacity: 0.9; }
        100% { transform: scale(1.25); opacity: 0; }
    }
    .noor-pulse-ring {
        position: absolute;
        inset: -6px;
        border-radius: 50%;
        border: 3px solid var(--np-accent);
        animation: noorPulseRing 1.8s ease-out infinite;
    }

    @keyframes noorFadeInUp {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .noor-fade-in-up { animation: noorFadeInUp .4s cubic-bezier(.16,1,.3,1) both; }

    /* App-like page changes: a quick cross-fade between pages; the nav bar stays put. */
    @view-transition { navigation: auto; }
    ::view-transition-old(root), ::view-transition-new(root) { animation-duration: .18s; }
    .noor-bottom-nav { view-transition-name: rihla-nav; }

    /* Feels like an app, not a web page: no grey tap flash, no accidental text selection on controls. */
    .noor button, .noor-nav-item, .noor-segmented { -webkit-user-select: none; user-select: none; touch-action: manipulation; }

    /* "You're offline" / "Synced" notice (noor-app-script). */
    .noor-status-pill {
        position: fixed; left: 50%; top: calc(10px + env(safe-area-inset-top)); z-index: 95;
        transform: translate(-50%, -140%); opacity: 0;
        max-width: calc(100% - 32px); box-sizing: border-box;
        display: flex; align-items: center; gap: 8px; padding: 9px 14px; border-radius: 999px;
        background: var(--np-text); color: var(--np-bg);
        font-size: 13px; font-weight: 700; box-shadow: var(--np-shadow-lg);
        transition: transform .3s cubic-bezier(.2,.8,.2,1), opacity .3s ease;
        pointer-events: none;
    }
    .noor-status-pill.visible { transform: translate(-50%, 0); opacity: 1; }
    .noor-status-pill[data-kind="ok"] { background: var(--np-primary-text); color: var(--np-bg); }

    @media (prefers-reduced-motion: reduce) {
        .noor *, .noor *::before, .noor *::after { animation-duration: 0.01ms !important; transition-duration: 0.01ms !important; }
        @view-transition { navigation: none; }
    }
