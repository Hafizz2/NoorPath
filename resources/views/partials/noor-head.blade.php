<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover, interactive-widget=resizes-content">
<meta name="csrf-token" content="{{ csrf_token() }}">
{{-- The phone's status bar matches the navy header at the top of every screen. --}}
<meta name="theme-color" content="#093D3F" media="(prefers-color-scheme: light)">
<meta name="theme-color" content="#0E4446" media="(prefers-color-scheme: dark)">
<title>@yield('title', 'Rihla')</title>

{{-- Installable app (Android, desktop) and "Add to Home Screen" on iPhone. --}}
<link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
{{-- Logo files are made from resources/brand/rihla-logo.png by `php artisan rihla:brand`. --}}
<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
<link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/brand/favicon-32.png') }}">
<link rel="icon" type="image/png" sizes="192x192" href="{{ asset('images/icons/icon-192.png') }}">
<link rel="apple-touch-icon" href="{{ asset('images/icons/apple-touch-icon.png') }}">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="Rihla">
<meta name="apple-mobile-web-app-status-bar-style" content="default">

{{-- Apply the saved theme before anything paints, so dark mode never flashes white. --}}
<script>
    /*
     * The design is drawn for a 390px-wide phone. On narrower phones (most are
     * 360px) shrink the whole interface in proportion instead of letting the
     * same-size text and icons crowd together. Wider phones keep 100%.
     */
    (function () {
        function fit() {
            var width = window.innerWidth || 390;
            var zoom = width < 390 ? Math.max(0.8, width / 390) : 1;
            document.documentElement.style.zoom = zoom === 1 ? '' : zoom.toFixed(3);
        }
        fit();
        window.addEventListener('resize', fit);
    })();

    (function () {
        var theme = null;
        try { theme = localStorage.getItem('rihla-theme'); } catch (e) {}
        if (theme === 'light' || theme === 'dark') {
            document.documentElement.setAttribute('data-theme', theme);
            document.querySelectorAll('meta[name="theme-color"]').forEach(function (m) {
                m.setAttribute('content', theme === 'dark' ? '#0E4446' : '#093D3F');
                m.removeAttribute('media');
            });
        }
    })();
</script>

{{--
    App-like page changes: the browser starts loading a page as soon as a
    finger touches its link (prerender), and pages cross-fade instead of
    flashing white. Browsers without support simply load pages normally.
--}}
<script type="speculationrules">
{
    "prerender": [{
        "where": { "and": [
            { "href_matches": "{{ parse_url(url('app'), PHP_URL_PATH) }}{/*}?" },
            { "not": { "href_matches": "{{ parse_url(url('app'), PHP_URL_PATH) }}/logout*" } },
            { "not": { "selector_matches": "[data-no-prerender]" } }
        ] },
        "eagerness": "moderate"
    }]
}
</script>

<script defer src="{{ asset('vendor/alpine-3.14.9.min.js') }}"></script>

@include('partials.noor-styles')
