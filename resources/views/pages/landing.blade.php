{{--
    The public landing page at the site root. A plain, fast website: no
    login, no service worker, no API calls. The learner app lives at /app.

    "Download for Android" goes to /download/android (APK now, Play later:
    ANDROID_APK_URL / ANDROID_PLAY_URL in .env). The visitor's phone decides
    which button leads: Android → download; iPhone and computers → the web
    app, with an "Add to Home Screen" guide on iPhone.

    Screenshots: public/images/landing/{locale}/{home,journey,lesson,quiz,
    checklist,guide}.webp — the app's screen only (no status bar), portrait,
    390×798 or 780×1596. A missing file falls back to the English one, then
    to a logo placeholder, so the page never shows a broken image.
--}}
@php
    $locale = app()->getLocale();
    $shot = function (string $name) use ($locale) {
        foreach (array_unique([$locale, 'en']) as $lang) {
            if (is_file(public_path("images/landing/{$lang}/{$name}.webp"))) {
                return asset("images/landing/{$lang}/{$name}.webp");
            }
        }

        return null;
    };
    $appUrl = route('home');

    $features = [
        ['map', __('A clear path from your first day'), __('No need to know where to start. Rihla begins with what a new revert needs first, then builds lesson by lesson: faith, purity, prayer, fasting and the rest.')],
        ['book-open', __('Short lessons in Amharic'), __('Each lesson is a few minutes long, in simple Amharic, taken from a trusted guide written for new Muslims.')],
        ['square-check', __('Quizzes that help you remember'), __('A few gentle questions after each lesson show what you have learned, and explain the answer when you miss one.')],
        ['droplet', __('Wudu and salat, step by step'), __('Practical guides with pictures show you exactly how to make wudu, pray, and say the morning and evening adhkar.')],
        ['calendar', __('Daily tasks and streaks'), __('Your five prayers, adhkar and good habits in one simple list. Small daily steps that become your new life.')],
        ['cloud-off', __('Learn anywhere, even offline'), __('Download your lessons once, then keep learning with no internet. Your progress syncs by itself later.')],
    ];

    // The journeys, in the order a revert takes them (published content, in the visitor's language).
    // Cached for 10 minutes; if the database can't be reached the section is simply left out.
    $journeys = collect(rescue(fn () => \Illuminate\Support\Facades\Cache::remember("landing-journeys:{$locale}", 600, fn () => \App\Models\Path::where('is_published', true)->orderBy('order')
        ->withCount(['levels as lesson_count' => fn ($q) => $q->join('lessons', 'lessons.level_id', '=', 'levels.id')
            ->where('levels.is_published', true)->where('lessons.is_published', true)])
        ->get()
        ->map(fn ($path) => ['title' => $path->getTranslation('title', $locale), 'lessons' => (int) $path->lesson_count])
        ->all()), [], false));

    $screens = [
        ['home', 'ios', __('Your day at a glance')],
        ['journey', 'android', __('Your journey map')],
        ['lesson', 'ios', __('Short, clear lessons')],
        ['quiz', 'android', __('Gentle quizzes')],
        ['checklist', 'ios', __('Daily tasks')],
        ['guide', 'android', __('Step-by-step guides')],
    ];

    $faqs = [
        [__('Who is Rihla for?'), __('For people who have recently accepted Islam — new reverts — who want to learn their new faith properly, from the very beginning. It is also helpful for anyone who wants to learn the basics of Islam well.')],
        [__('I just took my shahada. Where do I start?'), __('Open Rihla and start the first journey. Lessons are in order, so each one builds on the last: you always know what to learn next. Go at your own pace — a few minutes a day is enough.')],
        [__('Is Rihla free?'), __('Yes. Rihla is completely free, with no ads.')],
        [__('Do I need internet?'), __('Only to create your account and download the lessons the first time. After that, lessons, quizzes, daily tasks and your progress work without internet. Your progress is sent to your account when you are back online.')],
        [__('Which languages does Rihla speak?'), __('Rihla is made in Amharic first. You can switch to English at any time.')],
        [__('I have an iPhone. How do I install Rihla?'), __('Open the web app in Safari, tap the Share button, then "Add to Home Screen". Rihla then opens full screen like any other app and works offline.')],
        [__('Can I use the Android app and the web app with the same account?'), __('Yes. Log in with the same email and your lessons, streak and points are the same everywhere.')],
        [__('How do I delete my account?'), __('In the app: Profile → Delete my account. Or on the web at any time:').' '.route('account.delete')],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', $locale) }}" dir="ltr" data-platform="desktop">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ __('Rihla — learn Islam step by step, in Amharic') }}</title>
    <meta name="description" content="{{ __('For new reverts: learn Islam step by step from your first day, in short Amharic lessons with quizzes, daily tasks and guides. Free, works offline.') }}">
    <meta name="theme-color" content="#13294B">
    <link rel="canonical" href="{{ route('landing') }}">
    <meta property="og:title" content="{{ __('Rihla — learn Islam step by step, in Amharic') }}">
    <meta property="og:description" content="{{ __('For new reverts: learn Islam step by step from your first day, in short Amharic lessons with quizzes, daily tasks and guides. Free, works offline.') }}">
    <meta property="og:image" content="{{ asset('images/brand/play-feature-graphic.png') }}">
    <meta property="og:type" content="website">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/brand/favicon-32.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/icons/apple-touch-icon.png') }}">

    <script>
        (function () {
            // Opened from a home-screen icon made before the app moved to /app: go straight to the app.
            if ((window.matchMedia && matchMedia('(display-mode: standalone)').matches) || navigator.standalone) {
                location.replace({!! Js::from($appUrl) !!});
                return;
            }
            var ua = navigator.userAgent || '';
            var ios = /iPhone|iPad|iPod/i.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
            var android = /Android/i.test(ua);
            var root = document.documentElement;
            root.setAttribute('data-platform', android ? 'android' : ios ? 'ios' : 'desktop');
            // Only Safari can add a website to the iPhone Home Screen.
            if (ios) root.setAttribute('data-ios-browser', /CriOS|FxiOS|EdgiOS|OPiOS|GSA\/|FBAN|FBAV|Instagram|Telegram/i.test(ua) ? 'other' : 'safari');
            try {
                var theme = localStorage.getItem('rihla-theme');
                if (theme === 'light' || theme === 'dark') root.setAttribute('data-theme', theme);
            } catch (e) {}
        })();
    </script>

    @include('partials.noor-styles')

    <style>
        .lp { background: var(--np-bg); color: var(--np-text); font-family: var(--np-font-body); margin: 0; -webkit-font-smoothing: antialiased; }
        .lp *, .lp *::before, .lp *::after { box-sizing: border-box; }
        .lp a { color: inherit; }
        .lp-wrap { width: 100%; max-width: 1120px; margin: 0 auto; padding: 0 20px; }

        /* Header */
        .lp-top { position: absolute; inset: 0 0 auto; z-index: 5; padding-top: env(safe-area-inset-top); }
        .lp-top .lp-wrap { display: flex; align-items: center; justify-content: space-between; gap: 12px; height: 72px; }
        .lp .lp-brand { display: flex; align-items: center; gap: 10px; text-decoration: none; color: #fff; font-weight: 800; font-size: 20px; }
        .lp-top-right { display: flex; align-items: center; gap: 10px; }
        .lp-top .noor-lang-switch { background: rgba(255,255,255,0.1); }
        .lp-top .noor-lang-switch button { background: transparent; color: rgba(255,255,255,0.78); }
        .lp-top .noor-lang-switch button.active { background: #fff; color: #13294B; }
        .lp-open { display: none; height: 40px; padding: 0 16px; border-radius: 999px; align-items: center; font-weight: 700; font-size: 14px; text-decoration: none; color: #fff !important; border: 1px solid rgba(255,255,255,0.35); }
        @media (min-width: 720px) { .lp-open { display: inline-flex; } }

        /* Hero */
        .lp-hero { position: relative; overflow: hidden; background: radial-gradient(120% 90% at 85% 0%, #1E3A66 0%, #13294B 55%, #0D1E38 100%); color: #fff; padding: calc(96px + env(safe-area-inset-top)) 0 0; }
        .lp-hero::after { content: ""; position: absolute; inset: auto 0 0; height: 90px; background: linear-gradient(to bottom, transparent, var(--np-bg)); pointer-events: none; }
        .lp-hero-grid { display: grid; gap: 40px; align-items: center; }
        @media (min-width: 960px) { .lp-hero-grid { grid-template-columns: 1.05fr 1fr; gap: 24px; } }
        .lp-eyebrow { display: inline-flex; align-items: center; gap: 8px; padding: 6px 12px; border-radius: 999px; background: rgba(255,255,255,0.08); color: #E9C979; font-size: 13px; font-weight: 700; }
        .lp-h1 { font-family: var(--np-font-display); font-weight: 600; font-size: clamp(34px, 6vw, 56px); line-height: 1.08; letter-spacing: -0.5px; margin: 18px 0 16px; }
        .lp-h1 em { font-style: normal; color: #D4A646; }
        .lp-lead { font-size: clamp(16px, 2.2vw, 19px); line-height: 1.6; color: rgba(255,255,255,0.78); margin: 0 0 28px; max-width: 34em; }
        .lp-ctas { display: flex; flex-wrap: wrap; gap: 12px; }
        .lp-btn { display: inline-flex; align-items: center; justify-content: center; gap: 10px; min-height: 54px; padding: 0 22px; border-radius: 16px; font-weight: 800; font-size: 16px; text-decoration: none; border: 1.5px solid rgba(255,255,255,0.35); color: #fff !important; background: transparent; transition: transform .15s ease, background .15s ease; }
        .lp-btn:hover { transform: translateY(-1px); background: rgba(255,255,255,0.06); }
        .lp-btn.is-primary { background: #D4A646; border-color: #D4A646; color: #0B1220 !important; box-shadow: 0 10px 30px -10px rgba(212,166,70,0.7); }
        .lp-btn.is-primary:hover { background: #E0B556; }
        .lp-btn small { display: block; font-size: 11.5px; font-weight: 700; opacity: 0.75; }
        .lp-btn-text { display: flex; flex-direction: column; align-items: flex-start; line-height: 1.15; }
        /* Which button leads depends on the phone (set in <head>). Android: the download. Others: the web app. */
        .lp-cta-android { order: 2; }
        .lp-cta-web { order: 1; }
        [data-platform="android"] .lp-cta-android { order: 1; }
        [data-platform="android"] .lp-cta-web { order: 2; }
        .lp-notes { display: flex; flex-wrap: wrap; gap: 8px 18px; margin: 22px 0 0; padding: 0; list-style: none; font-size: 14px; color: rgba(255,255,255,0.72); }
        .lp-notes li { display: inline-flex; align-items: center; gap: 6px; }
        .lp-notes svg { color: #D4A646; }

        /* iPhone: Add to Home Screen */
        .lp-ios { display: none; margin-top: 22px; padding: 16px; border-radius: 18px; background: rgba(255,255,255,0.07); border: 1px solid rgba(255,255,255,0.12); max-width: 460px; }
        [data-platform="ios"] .lp-ios { display: block; }
        .lp-ios h2 { margin: 0 0 10px; font-size: 15px; font-weight: 800; }
        .lp-ios ol { margin: 0; padding: 0; list-style: none; display: grid; gap: 10px; counter-reset: s; }
        .lp-ios li { display: flex; gap: 10px; align-items: center; font-size: 14.5px; line-height: 1.4; color: rgba(255,255,255,0.86); counter-increment: s; }
        .lp-ios li::before { content: counter(s); flex-shrink: 0; width: 26px; height: 26px; border-radius: 50%; display: grid; place-items: center; background: #D4A646; color: #0B1220; font-weight: 800; font-size: 13px; }
        .lp-ios .lp-ios-key { display: inline-flex; vertical-align: -4px; padding: 2px 6px; border-radius: 6px; background: rgba(255,255,255,0.14); }
        .lp-ios-other { display: none; margin: 10px 0 0; font-size: 13.5px; color: #E9C979; }
        [data-ios-browser="other"] .lp-ios-other { display: block; }

        .lp-hero-phones { position: relative; display: flex; justify-content: center; align-items: flex-end; gap: 0; padding-bottom: 40px; min-height: 420px; }
        .lp-hero-phones .lp-device { --w: min(250px, 44vw); }
        .lp-hero-phones .lp-device:first-child { transform: rotate(-4deg) translateX(18px); z-index: 2; }
        .lp-hero-phones .lp-device:last-child { transform: rotate(5deg) translate(-18px, 34px); }

        /* Phone frames (CSS only, no images): an iPhone with a Dynamic Island, an Android phone with a punch-hole camera. */
        .lp-device { --w: 250px; position: relative; flex-shrink: 0; width: var(--w); aspect-ratio: 9 / 19.5; border-radius: calc(var(--w) * 0.17); padding: calc(var(--w) * 0.035); background: linear-gradient(145deg, #3a3f4a, #15171c 40%, #2b2f38); box-shadow: inset 0 0 0 1.5px #4b515e, 0 40px 80px -30px rgba(5,10,25,0.6), 0 18px 36px -18px rgba(5,10,25,0.5); }
        .lp-device::after { content: ""; position: absolute; right: calc(var(--w) * -0.012); top: 26%; width: calc(var(--w) * 0.014); height: 13%; border-radius: 0 3px 3px 0; background: #2b2f38; }
        .lp-device--android { border-radius: calc(var(--w) * 0.12); padding: calc(var(--w) * 0.028); background: linear-gradient(145deg, #2a2d33, #0f1013 45%, #24272d); }
        .lp-device--android::after { top: 20%; height: 9%; }
        .lp-screen { position: relative; height: 100%; border-radius: calc(var(--w) * 0.135); overflow: hidden; background: #13294B; container-type: inline-size; display: flex; flex-direction: column; }
        .lp-device--android .lp-screen { border-radius: calc(var(--w) * 0.095); }
        .lp-status { flex-shrink: 0; height: 12cqw; display: flex; align-items: center; justify-content: space-between; padding: 0 7cqw 0 9cqw; color: #fff; font: 700 4cqw/1 -apple-system, 'Segoe UI', Roboto, sans-serif; background: #13294B; position: relative; }
        .lp-device--android .lp-status { height: 9cqw; padding: 0 5cqw; font: 500 3.6cqw/1 Roboto, 'Segoe UI', sans-serif; }
        .lp-status-icons { display: inline-flex; align-items: center; gap: 1.4cqw; }
        .lp-status-icons svg { width: 4.4cqw; height: 4.4cqw; }
        .lp-status-icons .lp-battery { width: 7cqw; height: 3.4cqw; }
        .lp-device--ios .lp-status::before { content: ""; position: absolute; left: 50%; top: 2.6cqw; transform: translateX(-50%); width: 31cqw; height: 9cqw; border-radius: 6cqw; background: #000; }
        .lp-device--android .lp-status::before { content: ""; position: absolute; left: 50%; top: 2.2cqw; transform: translateX(-50%); width: 4.4cqw; height: 4.4cqw; border-radius: 50%; background: #000; box-shadow: 0 0 0 0.6cqw #111; }
        .lp-screen img { display: block; width: 100%; flex: 1; min-height: 0; object-fit: cover; object-position: top; background: var(--np-placeholder); }
        .lp-screen-empty { flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 5cqw; padding: 8cqw; text-align: center; background: radial-gradient(120% 70% at 50% 0%, #1E3A66, #13294B 60%, #0D1E38); color: #fff; font-weight: 800; font-size: 5.6cqw; line-height: 1.3; }
        .lp-device--ios .lp-screen::after { content: ""; position: absolute; left: 50%; bottom: 2.2cqw; transform: translateX(-50%); width: 36cqw; height: 1.4cqw; border-radius: 1cqw; background: rgba(15,27,45,0.55); }
        .lp-device--android .lp-screen::after { content: ""; position: absolute; left: 50%; bottom: 2cqw; transform: translateX(-50%); width: 28cqw; height: 1.2cqw; border-radius: 1cqw; background: rgba(15,27,45,0.45); }

        /* Sections */
        .lp-section { padding: 72px 0; }
        .lp-section-head { max-width: 640px; margin: 0 0 36px; }
        .lp-kicker { font-size: 13px; font-weight: 800; letter-spacing: 1px; text-transform: uppercase; color: var(--np-primary-text); }
        .lp-h2 { font-family: var(--np-font-display); font-weight: 600; font-size: clamp(28px, 4vw, 40px); line-height: 1.15; margin: 10px 0 12px; }
        .lp-sub { margin: 0; font-size: 17px; line-height: 1.6; color: var(--np-text-muted); }

        .lp-features { display: grid; gap: 16px; grid-template-columns: 1fr; }
        @media (min-width: 640px) { .lp-features { grid-template-columns: repeat(2, 1fr); } }
        @media (min-width: 960px) { .lp-features { grid-template-columns: repeat(3, 1fr); } }
        .lp-feature { padding: 22px; border-radius: 20px; background: var(--np-surface); border: 1px solid var(--np-border); box-shadow: var(--np-shadow); }
        .lp-feature h3 { margin: 14px 0 6px; font-size: 18px; font-weight: 800; }
        .lp-feature p { margin: 0; font-size: 15px; line-height: 1.55; color: var(--np-text-muted); }

        .lp-steps { list-style: none; margin: 0; padding: 0; display: grid; gap: 10px; grid-template-columns: 1fr; counter-reset: none; }
        @media (min-width: 720px) { .lp-steps { grid-template-columns: repeat(2, 1fr); } }
        @media (min-width: 1040px) { .lp-steps { grid-template-columns: repeat(3, 1fr); } }
        .lp-steps li { display: flex; align-items: center; gap: 14px; padding: 14px 16px; border-radius: 16px; background: var(--np-surface); border: 1px solid var(--np-border); }
        .lp-step-num { flex-shrink: 0; width: 36px; height: 36px; border-radius: 50%; display: grid; place-items: center; background: var(--np-primary-soft); color: var(--np-primary-text); font-weight: 800; font-size: 15px; }
        .lp-steps li:first-child .lp-step-num { background: #D4A646; color: #0B1220; }
        .lp-step-title { flex: 1; min-width: 0; font-weight: 800; font-size: 16px; }
        .lp-step-meta { flex-shrink: 0; font-size: 13px; color: var(--np-text-muted); font-weight: 700; }
        .lp-gallery { display: flex; gap: 28px; overflow-x: auto; padding: 8px 20px 36px; margin: 0 -20px; scroll-snap-type: x mandatory; scrollbar-width: none; }
        .lp-gallery::-webkit-scrollbar { display: none; }
        .lp-gallery figure { margin: 0; scroll-snap-align: center; display: flex; flex-direction: column; align-items: center; gap: 16px; }
        .lp-gallery figcaption { font-weight: 700; font-size: 15px; color: var(--np-text-muted); }
        .lp-gallery .lp-device { --w: 230px; }
        @media (min-width: 1100px) { .lp-gallery { justify-content: center; flex-wrap: wrap; overflow: visible; } .lp-gallery .lp-device { --w: 220px; } }

        .lp-band { border-radius: 28px; padding: 36px 28px; background: var(--np-hero); color: #fff; display: grid; gap: 20px; align-items: center; }
        @media (min-width: 860px) { .lp-band { grid-template-columns: auto 1fr auto; padding: 40px 44px; gap: 32px; } }
        .lp-band h2 { margin: 0 0 6px; font-family: var(--np-font-display); font-weight: 600; font-size: clamp(24px, 3.4vw, 32px); }
        .lp-band p { margin: 0; color: rgba(255,255,255,0.75); line-height: 1.6; font-size: 16px; }
        .lp-band-icon { width: 64px; height: 64px; border-radius: 20px; display: grid; place-items: center; background: rgba(212,166,70,0.16); color: #D4A646; }

        .lp-faq { display: grid; gap: 12px; max-width: 820px; }
        .lp-faq details { border-radius: 18px; background: var(--np-surface); border: 1px solid var(--np-border); padding: 0 20px; }
        .lp-faq summary { cursor: pointer; list-style: none; display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 18px 0; font-weight: 800; font-size: 16.5px; }
        .lp-faq summary::-webkit-details-marker { display: none; }
        .lp-faq summary svg { flex-shrink: 0; transition: transform .2s ease; color: var(--np-text-faint); }
        .lp-faq details[open] summary svg { transform: rotate(180deg); }
        .lp-faq details p { margin: 0 0 18px; line-height: 1.65; color: var(--np-text-muted); font-size: 15.5px; overflow-wrap: anywhere; }

        .lp-final { text-align: center; padding: 80px 0; }
        .lp-final .lp-ctas { justify-content: center; }
        .lp-final .lp-btn { border-color: var(--np-border-strong); color: var(--np-text) !important; }
        .lp-final .lp-btn:hover { background: var(--np-surface-2); }
        .lp-final .lp-btn.is-primary { color: #0B1220 !important; border-color: #D4A646; }

        .lp-foot { border-top: 1px solid var(--np-border); padding: 28px 0 calc(28px + env(safe-area-inset-bottom)); font-size: 14px; color: var(--np-text-muted); }
        .lp-foot .lp-wrap { display: flex; flex-wrap: wrap; gap: 14px 24px; align-items: center; justify-content: space-between; }
        .lp-foot nav { display: flex; flex-wrap: wrap; gap: 10px 20px; }
        .lp-foot a { text-decoration: none; }
        .lp-foot a:hover { color: var(--np-text); }

        @media (prefers-reduced-motion: reduce) { .lp-btn, .lp-faq summary svg { transition: none; } }
        :focus-visible { outline: 3px solid #D4A646; outline-offset: 3px; }
    </style>
</head>
<body class="lp">

@php
    $device = function (string $name, string $kind, string $alt, bool $eager = false) use ($shot) {
        return view('partials.landing-device', ['src' => $shot($name), 'kind' => $kind, 'alt' => $alt, 'eager' => $eager])->render();
    };
@endphp

<header class="lp-top">
    <div class="lp-wrap">
        <a class="lp-brand" href="{{ route('landing') }}">
            @include('partials.rihla-logo', ['size' => 40])
            <span>Rihla</span>
        </a>
        <div class="lp-top-right">
            @include('partials.noor-language-switch')
            <a class="lp-open" href="{{ $appUrl }}">{{ __('Open the web app') }}</a>
        </div>
    </div>
</header>

<main>
    <section class="lp-hero">
        <div class="lp-wrap lp-hero-grid">
            <div>
                <span class="lp-eyebrow"><x-app-icon name="sparkles" :size="16" />{{ __('For new reverts · in Amharic') }}</span>
                <h1 class="lp-h1">{!! __('Welcome to Islam. <em>Now learn it, step by step.</em>') !!}</h1>
                <p class="lp-lead">{{ __('Rihla is made for new reverts. It walks you through Islam from your very first day — faith, wudu, prayer, fasting and everyday life — in short Amharic lessons, one step at a time. With quizzes, daily tasks and guides, and it works without internet.') }}</p>

                <div class="lp-ctas" id="download">
                    <a class="lp-btn lp-cta-android is-primary-android" href="{{ route('download.android') }}">
                        <x-app-icon name="download" :size="22" />
                        <span class="lp-btn-text">{{ __('Download for Android') }}<small>{{ config('services.android.play_url') ? __('On Google Play') : __('Free · Android 7 and newer') }}</small></span>
                    </a>
                    <a class="lp-btn lp-cta-web is-primary-web is-primary" href="{{ $appUrl }}">
                        <x-app-icon name="globe" :size="22" />
                        <span class="lp-btn-text">{{ __('Use the web app') }}<small>{{ __('iPhone, computer, any browser') }}</small></span>
                    </a>
                </div>

                <div class="lp-ios" role="note">
                    <h2>{{ __('On iPhone: add Rihla to your Home Screen') }}</h2>
                    <ol>
                        <li><span>{!! __('Open :link in Safari.', ['link' => '<a href="'.e($appUrl).'" style="color: #E9C979; font-weight: 800;">'.e(__('the web app')).'</a>']) !!}</span></li>
                        <li><span>{{ __('Tap the Share button') }} <span class="lp-ios-key"><x-app-icon name="share" :size="16" /></span></span></li>
                        <li><span>{{ __('Choose "Add to Home Screen"') }} <span class="lp-ios-key"><x-app-icon name="plus" :size="16" /></span></span></li>
                    </ol>
                    <p class="lp-ios-other">{{ __('This only works in Safari. Copy this page\'s address and open it in Safari first.') }}</p>
                </div>

                <ul class="lp-notes">
                    <li><x-app-icon name="check-circle" :size="16" />{{ __('Free, no ads') }}</li>
                    <li><x-app-icon name="cloud-off" :size="16" />{{ __('Works offline') }}</li>
                    <li><x-app-icon name="globe" :size="16" />{{ __('Amharic & English') }}</li>
                </ul>
            </div>

            <div class="lp-hero-phones" aria-hidden="true">
                {!! $device('home', 'ios', __('Your day at a glance'), true) !!}
                {!! $device('journey', 'android', __('Your journey map'), true) !!}
            </div>
        </div>
    </section>

    <section class="lp-section">
        <div class="lp-wrap">
            <div class="lp-section-head">
                <span class="lp-kicker">{{ __('Made for reverts') }}</span>
                <h2 class="lp-h2">{{ __('Everything a new revert needs, in the right order') }}</h2>
                <p class="lp-sub">{{ __('Starting a new faith can feel like a lot. Rihla gives you one clear path, so you always know your next step — and never have to learn it all at once.') }}</p>
            </div>
            <div class="lp-features">
                @foreach ($features as [$icon, $title, $text])
                    <article class="lp-feature">
                        <span class="noor-icon-tile" style="width: 48px; height: 48px; border-radius: 14px;"><x-app-icon :name="$icon" :size="24" /></span>
                        <h3>{{ $title }}</h3>
                        <p>{{ $text }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    @if ($journeys->isNotEmpty())
    <section class="lp-section" style="padding-top: 24px;">
        <div class="lp-wrap">
            <div class="lp-section-head">
                <span class="lp-kicker">{{ __('Your path') }}</span>
                <h2 class="lp-h2">{{ __('From your shahada to everyday life, step by step') }}</h2>
                <p class="lp-sub">{{ __(':count journeys and :lessons short lessons, in the order you need them.', ['count' => $journeys->count(), 'lessons' => $journeys->sum('lessons')]) }}</p>
            </div>
            <ol class="lp-steps">
                @foreach ($journeys as $i => $journey)
                    <li>
                        <span class="lp-step-num">{{ $i + 1 }}</span>
                        <span class="lp-step-title">{{ $journey['title'] }}</span>
                        <span class="lp-step-meta">{{ trans_choice(':count lesson|:count lessons', $journey['lessons'], ['count' => $journey['lessons']]) }}</span>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>
    @endif

    <section class="lp-section" style="padding-top: 24px;">
        <div class="lp-wrap">
            <div class="lp-section-head">
                <span class="lp-kicker">{{ __('Screenshots') }}</span>
                <h2 class="lp-h2">{{ __('A look inside Rihla') }}</h2>
            </div>
            <div class="lp-gallery">
                @foreach ($screens as [$name, $kind, $caption])
                    <figure>
                        {!! $device($name, $kind, $caption) !!}
                        <figcaption>{{ $caption }}</figcaption>
                    </figure>
                @endforeach
            </div>
        </div>
    </section>

    <section class="lp-section" style="padding-top: 24px;">
        <div class="lp-wrap">
            <div class="lp-band">
                <span class="lp-band-icon"><x-app-icon name="cloud-off" :size="30" /></span>
                <div>
                    <h2>{{ __('Learn anywhere, even without internet') }}</h2>
                    <p>{{ __('The Android app downloads your lessons once. After that your journey, quizzes, daily tasks and streak all work offline, and your progress syncs by itself when you are back online.') }}</p>
                </div>
                <a class="lp-btn is-primary" href="{{ route('download.android') }}"><x-app-icon name="download" :size="20" />{{ __('Get the app') }}</a>
            </div>
        </div>
    </section>

    <section class="lp-section">
        <div class="lp-wrap">
            <div class="lp-section-head">
                <span class="lp-kicker">{{ __('Questions') }}</span>
                <h2 class="lp-h2">{{ __('Frequently asked questions') }}</h2>
            </div>
            <div class="lp-faq">
                @foreach ($faqs as $i => [$q, $a])
                    <details @if ($i === 0) open @endif>
                        <summary>{{ $q }} <x-app-icon name="chevron-down" :size="20" /></summary>
                        <p>{{ $a }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    </section>

    <section class="lp-final">
        <div class="lp-wrap">
            @include('partials.rihla-logo', ['size' => 72, 'style' => 'margin: 0 auto 18px;'])
            <h2 class="lp-h2" style="margin-top: 0;">{{ __('Start your journey today') }}</h2>
            <p class="lp-sub" style="margin: 0 auto 28px; max-width: 520px;">{{ __('It takes a minute to sign up. Your first lesson is waiting.') }}</p>
            <div class="lp-ctas">
                <a class="lp-btn lp-cta-android is-primary-android" href="{{ route('download.android') }}"><x-app-icon name="download" :size="20" />{{ __('Download for Android') }}</a>
                <a class="lp-btn lp-cta-web is-primary-web is-primary" href="{{ $appUrl }}"><x-app-icon name="globe" :size="20" />{{ __('Use the web app') }}</a>
            </div>
        </div>
    </section>
</main>

<footer class="lp-foot">
    <div class="lp-wrap">
        <span>© {{ now()->year }} Rihla</span>
        <nav aria-label="{{ __('Legal') }}">
            <a href="{{ route('legal.privacy') }}">{{ __('Privacy Policy') }}</a>
            <a href="{{ route('legal.terms') }}">{{ __('Terms of use') }}</a>
            <a href="{{ route('account.delete') }}">{{ __('Delete your account') }}</a>
            <a href="{{ route('about') }}">{{ __('About us') }}</a>
        </nav>
    </div>
</footer>

<script>
    // The leading button: the web app by default, the Android download on Android phones.
    if (document.documentElement.getAttribute("data-platform") === "android") {
        document.querySelectorAll(".is-primary-web").forEach(function (a) { a.classList.remove("is-primary"); });
        document.querySelectorAll(".is-primary-android").forEach(function (a) { a.classList.add("is-primary"); });
    }
</script>
</body>
</html>
