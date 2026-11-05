{{--
    The Rihla logo on its own white rounded plate, the same everywhere (navy
    header, light page, dark mode); the logo itself never changes colour.
    $size is the plate's height in px. Made from resources/brand/rihla-logo.png
    by `php artisan rihla:brand`.
--}}
@php $size = $size ?? 48; @endphp
<img src="{{ asset('images/brand/rihla-logo.webp') }}" alt="Rihla — رحلة · ሪሕላ" width="{{ $size }}" height="{{ $size }}"
     style="display: block; width: {{ $size }}px; height: {{ $size }}px; filter: drop-shadow(0 6px 18px rgba(11, 18, 32, 0.22)); {{ $style ?? '' }}" decoding="async">
