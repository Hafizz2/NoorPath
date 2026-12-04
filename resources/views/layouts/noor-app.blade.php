<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="ltr">
<head>
    @include('partials.noor-head')
    @yield('extra-head')
</head>
<body class="noor">
    @include('partials.noor-get-app')

    <div style="position: relative; min-height: 100vh; max-width: 480px; margin: 0 auto;">
        <div style="padding: 20px 20px calc(110px + env(safe-area-inset-bottom));">
            @yield('content')
        </div>

        @include('partials.noor-bottom-nav', ['navActive' => $navActive ?? null])
    </div>

    @include('partials.noor-app-script')
    @include('partials.noor-popups')
    @include('partials.noor-search-engine')
    @include('partials.noor-chat', ['chatFabRaised' => $chatFabRaised ?? false])
    @yield('scripts')
</body>
</html>
