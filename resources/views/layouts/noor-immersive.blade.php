<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="ltr">
<head>
    @include('partials.noor-head')
    @yield('extra-head')
</head>
<body class="noor">
    @include('partials.noor-get-app')

    <div style="position: relative; min-height: 100vh; max-width: 480px; margin: 0 auto;">
        @yield('content')
    </div>

    @include('partials.noor-app-script')
    @include('partials.noor-popups')
    @yield('scripts')
</body>
</html>
