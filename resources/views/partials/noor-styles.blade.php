<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,800&family=Figtree:wght@400;500;600;700;800&family=Amiri:wght@400;700&family=Noto+Sans+Ethiopic:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>
    :root {
        --np-bg: #0D0A1F;
        --np-text: #FFFFFF;
        --np-text-muted: rgba(255,255,255,0.74);
        --np-gold: #FFC857;
        --np-gold-shadow: #D9962B;
        --np-gold-soft: #FDE68A;
        --np-ink: #1A1033;
        --np-emerald: #10B981;
        --np-emerald-light: #34D399;
        --np-emerald-light-2: #6EE7B7;
        --np-emerald-deep: #059669;
        --np-emerald-deep-2: #065F46;
        --np-emerald-deep-3: #064E3B;
        --np-violet: #7C3AED;
        --np-cyan: #06B6D4;
        --np-cyan-light: #67E8F9;
        --np-flame: #FF8A3D;
        --np-heart: #FF6B8B;
    }

    body.noor {
        margin: 0;
        background: var(--np-bg);
        color: var(--np-text);
        font-family: 'Figtree', 'Noto Sans Ethiopic', system-ui, sans-serif;
        -webkit-font-smoothing: antialiased;
    }

    /* The decorative background blobs are intentionally positioned partly
       off-screen (negative left/top). They're clipped by this dedicated
       layer instead of by overflow:hidden on a shared page wrapper —
       putting overflow:hidden on any ancestor of a position:fixed header
       or bottom nav is a well-known cause of those "fixed" elements
       scrolling away with the content on mobile Safari. */
    .noor-blob-layer {
        position: absolute;
        inset: 0;
        overflow: hidden;
        z-index: 0;
        pointer-events: none;
    }
    .noor a { color: inherit; text-decoration: none; }
    .noor button { font-family: inherit; }
    .noor [x-cloak] { display: none !important; }

    .noor-display {
        /* Ge'ez script (Amharic, Tigrinya) falls through to Noto Sans Ethiopic. */
        font-family: 'Bricolage Grotesque', 'Figtree', 'Noto Sans Ethiopic', sans-serif;
        font-weight: 800;
        letter-spacing: -0.5px;
    }
    .noor-arabic {
        font-family: 'Amiri', serif;
        font-size: 27px;
        line-height: 1.9;
    }

    .noor-blob {
        position: absolute;
        border-radius: 50%;
        pointer-events: none;
        filter: blur(56px);
    }

    .noor-glass {
        background: rgba(255,255,255,0.09);
        backdrop-filter: blur(22px) saturate(160%);
        -webkit-backdrop-filter: blur(22px) saturate(160%);
        border: 1px solid rgba(255,255,255,0.2);
        box-shadow: inset 0 1px 0 rgba(255,255,255,0.28), 0 14px 34px rgba(6,3,24,0.4);
    }

    .noor-chip {
        display: flex;
        align-items: center;
        gap: 6px;
        height: 36px;
        padding: 0 12px;
        border-radius: 999px;
        font-weight: 700;
        font-size: 15px;
    }

    .noor-input-row {
        display: flex;
        align-items: center;
        gap: 10px;
        height: 54px;
        padding: 0 14px;
        border-radius: 16px;
        background: rgba(255,255,255,0.08);
        border: 1px solid rgba(255,255,255,0.22);
    }
    .noor-input-row input {
        flex-grow: 1;
        min-width: 0;
        height: 100%;
        border: none;
        outline: none;
        background: transparent;
        color: #fff;
        font-family: inherit;
        font-size: 16px;
    }
    .noor-input-row input::placeholder { color: rgba(255,255,255,0.45); }

    .noor-gold-btn {
        height: 56px;
        border: none;
        border-radius: 18px;
        background: var(--np-gold);
        color: var(--np-ink);
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        font-weight: 800;
        font-size: 17px;
        box-shadow: 0 5px 0 var(--np-gold-shadow);
        cursor: pointer;
        width: 100%;
        transition: transform .12s ease;
    }
    .noor-gold-btn:active { transform: translateY(3px); box-shadow: 0 2px 0 var(--np-gold-shadow); }
    .noor-gold-btn:disabled { opacity: .55; cursor: default; }
    .noor-gold-btn:disabled:active { transform: none; box-shadow: 0 5px 0 var(--np-gold-shadow); }

    .noor-glass-btn {
        height: 52px;
        border-radius: 16px;
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        font-weight: 700;
        font-size: 15px;
        cursor: pointer;
        width: 100%;
    }

    .noor-progress-track {
        height: 10px;
        border-radius: 999px;
        background: rgba(255,255,255,0.14);
        overflow: hidden;
    }
    .noor-progress-track.thin { height: 6px; }
    .noor-progress-fill {
        height: 100%;
        border-radius: 999px;
        background: linear-gradient(90deg, var(--np-emerald), var(--np-gold));
    }

    .noor-bottom-nav {
        position: fixed;
        left: 16px;
        right: 16px;
        bottom: 18px;
        max-width: 398px;
        margin: 0 auto;
        height: 68px;
        box-sizing: border-box;
        padding: 8px;
        border-radius: 28px;
        display: flex;
        gap: 4px;
        z-index: 40;
    }
    .noor-nav-item {
        flex: 1 1 0;
        min-width: 0;
        height: 52px;
        border-radius: 18px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 3px;
        font-size: 10.5px;
        font-weight: 600;
        color: rgba(255,255,255,0.74);
    }
    .noor-nav-item.active {
        background: rgba(255,255,255,0.16);
        color: #fff;
    }

    .noor-fab {
        position: fixed;
        right: 20px;
        bottom: 100px;
        width: 58px;
        height: 58px;
        border-radius: 50%;
        background: var(--np-gold);
        color: var(--np-ink);
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 8px 0 var(--np-gold-shadow), 0 18px 30px rgba(6,3,24,0.45);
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
        border-radius: 18px; border: 1px solid rgba(255,255,255,0.22);
        background: rgba(255,255,255,0.08); color: #fff; font-family: inherit; font-size: 16px; font-weight: 600;
        text-align: left; cursor: pointer;
    }
    .noor-picker-trigger:focus-visible { outline: 2px solid #FFC857; outline-offset: 2px; }
    .noor-picker-trigger.compact { width: auto; min-height: 40px; padding: 0 12px; border-radius: 14px; font-size: 14px; font-weight: 700; }
    .noor-picker-value { flex-grow: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .noor-picker-value.placeholder { color: rgba(255,255,255,0.55); font-weight: 500; }
    .noor-sheet-layer { position: fixed; inset: 0; z-index: 90; display: flex; align-items: flex-end; justify-content: center; }
    .noor-sheet-backdrop { position: absolute; inset: 0; background: rgba(6,3,20,0.6); backdrop-filter: blur(4px); }
    .noor-sheet {
        position: relative; width: 100%; max-width: 480px; max-height: 78vh; box-sizing: border-box;
        padding: 10px 18px calc(18px + env(safe-area-inset-bottom)); border-radius: 28px 28px 0 0;
        background: rgba(30,24,64,0.96); border: 1px solid rgba(255,255,255,0.16); border-bottom: none;
        box-shadow: 0 -20px 50px rgba(0,0,0,0.5);
        display: flex; flex-direction: column; gap: 14px; color: #fff;
    }
    .noor-sheet-enter { transition: transform 0.25s cubic-bezier(.2,.8,.2,1), opacity 0.2s ease; }
    .noor-sheet-from { transform: translateY(100%); opacity: 0.6; }
    .noor-sheet-handle { width: 42px; height: 5px; border-radius: 999px; background: rgba(255,255,255,0.3); margin: 0 auto; flex-shrink: 0; }
    .noor-sheet-close { width: 36px; height: 36px; border-radius: 12px; border: none; background: rgba(255,255,255,0.1); color: #fff; display: flex; align-items: center; justify-content: center; cursor: pointer; padding: 0; }
    .noor-sheet-list { overflow-y: auto; display: flex; flex-direction: column; gap: 4px; margin: 0 -6px; padding: 0 6px; overscroll-behavior: contain; }
    .noor-sheet-option {
        min-height: 52px; padding: 0 14px; border-radius: 16px; border: 1px solid transparent;
        background: transparent; color: #fff; font-family: inherit; font-size: 16px; font-weight: 600;
        display: flex; align-items: center; justify-content: space-between; gap: 12px; text-align: left; cursor: pointer; flex-shrink: 0;
    }
    .noor-sheet-option:hover { background: rgba(255,255,255,0.06); }
    .noor-sheet-option.selected { background: rgba(255,200,87,0.12); border-color: rgba(255,200,87,0.45); }

    /* Loading feedback — a thin bar at the very top while data or a page is loading. */
    .noor-topbar {
        position: fixed; top: 0; left: 0; height: 3px; width: 0; z-index: 100;
        background: linear-gradient(90deg, #34D399, #FFC857);
        box-shadow: 0 0 10px rgba(255,200,87,0.6);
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
    @keyframes noorShimmer { 0% { background-position: -200px 0; } 100% { background-position: 200px 0; } }
    .noor .animate-pulse, .noor-skeleton {
        background: linear-gradient(90deg, rgba(255,255,255,0.05) 0%, rgba(255,255,255,0.12) 50%, rgba(255,255,255,0.05) 100%) !important;
        background-size: 400px 100% !important;
        animation: noorShimmer 1.3s ease-in-out infinite !important;
    }

    @keyframes noorPulseRing {
        0% { transform: scale(0.85); opacity: 0.9; }
        100% { transform: scale(1.25); opacity: 0; }
    }
    .noor-pulse-ring {
        position: absolute;
        inset: -6px;
        border-radius: 50%;
        border: 3px solid var(--np-gold);
        animation: noorPulseRing 1.8s ease-out infinite;
    }

    @keyframes noorFadeInUp {
        from { opacity: 0; transform: translateY(14px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .noor-fade-in-up { animation: noorFadeInUp .5s cubic-bezier(.16,1,.3,1) both; }
</style>
