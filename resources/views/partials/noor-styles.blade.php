<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,800&family=Figtree:wght@400;500;600;700;800&family=Amiri:wght@400;700&display=swap" rel="stylesheet">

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
        font-family: 'Figtree', system-ui, sans-serif;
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
        font-family: 'Bricolage Grotesque', 'Figtree', sans-serif;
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
