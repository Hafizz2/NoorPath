{{--
    The Rihla logo, made from resources/brand by `php artisan rihla:brand`.
    $size is its height in px.
      - default: the whole logo (R tile + رحلة · ሪሕላ · RIHLA)
      - 'wordmark' => true: the words only
      - 'mark' => true: the R tile only (icons, very small spaces)
    Words are teal on light pages and ivory in dark mode or on a teal panel ('onHero' => true).
--}}
@php
    $size = $size ?? 48;
    $kind = ($mark ?? false) ? 'mark' : (($wordmark ?? false) ? 'wordmark' : 'lockup');
@endphp
@if ($kind === 'mark')
    <img src="{{ asset('images/brand/rihla-logo.webp') }}" alt="Rihla — رحلة · ሪሕላ" width="{{ $size }}" height="{{ $size }}"
         style="display: block; width: {{ $size }}px; height: {{ $size }}px; border-radius: {{ round($size * .225) }}px;{{ ($onHero ?? false) ? ' box-shadow: 0 0 0 1px rgba(255,255,255,0.22);' : '' }} {{ $style ?? '' }}" decoding="async">
@else
    @php
        $ratio = $kind === 'lockup' ? 969 / 300 : 900 / 396;
        $width = (int) round($size * $ratio);
        $file = $kind === 'lockup' ? 'rihla-lockup' : 'rihla-wordmark';
    @endphp
    <span class="rihla-wordmark{{ ($onHero ?? false) ? ' on-hero' : '' }}" role="img" aria-label="Rihla — رحلة · ሪሕላ"
          style="display: block; width: {{ $width }}px; max-width: 100%; aspect-ratio: {{ $width }} / {{ $size }}; height: auto; {{ $style ?? '' }}">
        <img class="rihla-wordmark-dark" src="{{ asset("images/brand/{$file}.webp") }}" alt="" width="{{ $width }}" height="{{ $size }}" decoding="async">
        <img class="rihla-wordmark-light" src="{{ asset("images/brand/{$file}-light.webp") }}" alt="" width="{{ $width }}" height="{{ $size }}" decoding="async">
    </span>
@endif
