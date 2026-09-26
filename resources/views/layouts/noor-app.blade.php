<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="ltr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Noor Path')</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    @include('partials.noor-styles')
    @yield('extra-head')
</head>
<body class="noor" style="background: var(--np-bg);">

    <div style="position: relative; min-height: 100vh; max-width: 480px; margin: 0 auto;">
        <div class="noor-blob-layer">
            @yield('blobs')
        </div>

        <div style="position: relative; z-index: 1; padding: 20px 20px 118px;">
            @yield('content')
        </div>

        @include('partials.noor-bottom-nav', ['navActive' => $navActive ?? null])
    </div>

    @include('partials.noor-app-script')
    @yield('scripts')
</body>
</html>
