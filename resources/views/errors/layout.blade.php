{{--
    Rihla's own error pages (404, 403, 419 …). Self-contained on purpose: no
    session, no signed-in user, no app scripts — they must render even when
    something else on the server is broken. Each page passes: code, icon,
    title, text.
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover, interactive-widget=resizes-content">
    <meta name="theme-color" content="#093D3F">
    <meta name="robots" content="noindex">
    <title>{{ $code }} · {{ $title }} · Rihla</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    @include('partials.noor-styles')
    <script>
        (function () {
            var theme = null;
            try { theme = localStorage.getItem('rihla-theme'); } catch (e) {}
            if (theme === 'light' || theme === 'dark') document.documentElement.setAttribute('data-theme', theme);
        })();
    </script>
    <style>
        body { margin: 0; background: var(--np-bg); color: var(--np-text); font-family: var(--np-font-body); }
        .err { box-sizing: border-box; min-height: 100vh; min-height: 100dvh; display: flex; flex-direction: column; }
        .err-top { position: relative; overflow: hidden; isolation: isolate; background: var(--np-hero); color: var(--np-on-hero);
            padding: calc(28px + env(safe-area-inset-top)) 24px 32px; border-radius: 0 0 32px 32px; text-align: center; }
        .err-actions a { text-decoration: none; }
        .err-code { font-family: var(--np-font-display); font-size: 72px; line-height: 1; letter-spacing: -2px; margin: 22px 0 0; color: var(--np-hero-accent); }
        .err-steps { display: flex; justify-content: center; gap: 10px; margin-top: 14px; opacity: .55; }
        .err-steps span { width: 8px; height: 8px; border-radius: 50%; background: var(--np-hero-accent); }
        .err-steps span:nth-child(2) { opacity: .6; } .err-steps span:nth-child(3) { opacity: .3; }
        /* Below the header, never over it: the logo, the code and the card each keep their own space. */
        .err-card { margin: 24px 20px 0; padding: 26px 22px; border-radius: 24px; background: var(--np-surface); border: 1px solid var(--np-border);
            box-shadow: var(--np-shadow-lg); display: flex; flex-direction: column; align-items: center; gap: 12px; text-align: center; max-width: 440px; align-self: center; width: calc(100% - 40px); box-sizing: border-box; }
        .err-icon { width: 56px; height: 56px; border-radius: 18px; display: grid; place-items: center; background: var(--np-accent-soft); color: var(--np-accent-text); }
        .err-card h1 { margin: 0; font-family: var(--np-font-display); font-size: 24px; line-height: 1.25; }
        .err-card p { margin: 0; font-size: 15px; line-height: 1.55; color: var(--np-text-muted); }
        .err-actions { display: flex; flex-direction: column; gap: 10px; width: 100%; margin-top: 8px; }
        .err-foot { margin: auto 0 0; padding: 28px 20px calc(20px + env(safe-area-inset-bottom)); text-align: center; font-size: 12px; color: var(--np-text-faint); }
    </style>
</head>
<body>
<main class="err">
    <section class="err-top">
        <div style="display: flex; justify-content: center;">@include('partials.rihla-logo', ['onHero' => true, 'size' => 48])</div>
        <p class="err-code" aria-hidden="true">{{ $code }}</p>
        <div class="err-steps" aria-hidden="true"><span></span><span></span><span></span></div>
    </section>
    <section class="err-card" role="alert">
        <span class="err-icon"><x-app-icon :name="$icon" :size="26" /></span>
        <h1>{{ $title }}</h1>
        <p>{{ $text }}</p>
        <div class="err-actions">
            @if ($retry ?? false)
                <button type="button" class="noor-btn-primary" onclick="location.reload()"><x-app-icon name="refresh" :size="18" /><span>{{ __('Try again') }}</span></button>
                <a href="{{ url('/app') }}" class="noor-btn-secondary">{{ __('Back to home') }}</a>
            @else
                <a href="{{ url('/app') }}" class="noor-btn-primary"><x-app-icon name="home" :size="18" /><span>{{ __('Back to home') }}</span></a>
                <button type="button" class="noor-btn-secondary" onclick="history.length > 1 ? history.back() : location.assign('{{ url('/app') }}')">{{ __('Go back') }}</button>
            @endif
        </div>
    </section>
    <p class="err-foot">{{ __('Every journey has a few wrong turns. You are still on the path.') }}</p>
</main>
</body>
</html>
