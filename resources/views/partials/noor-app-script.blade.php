{{--
    The app's JavaScript. Only what differs per person or page is written
    into the page; the rest is two cached files (App\Support\AppAssets):
    the UI text for this language, and the shared script (assets/app-js).
--}}
<script>
    const NOOR_LOCALE = {!! Js::from(app()->getLocale()) !!};
    const NOOR_INTL_LOCALE = NOOR_LOCALE + '-ET';
    // The app lives at /app; the API, cached files and uploads at the site root. The site
    // may itself be in a subfolder (e.g. XAMPP's htdocs/<project>/public): see noorUrl().
    const NOOR_BASE = {!! Js::from(rtrim(url('app'), '/')) !!};
    const NOOR_ROOT = {!! Js::from(rtrim(url('/'), '/')) !!};
    const NOOR_USER_ID = {!! Js::from(auth()->id()) !!};
</script>
<script src="{{ \App\Support\AppAssets::url('lang', app()->getLocale()) }}"></script>
<script src="{{ \App\Support\AppAssets::url('app.js') }}"></script>
