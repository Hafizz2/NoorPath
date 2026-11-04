{{-- Rihla mark: an open doorway (the journey) under a small crescent. $size in px, $wordmark adds the name, $onHero for the navy panel. --}}
@php $size = $size ?? 48; $onHero = $onHero ?? false; @endphp
<span style="display: inline-flex; align-items: center; gap: {{ round($size / 5) }}px; color: {{ $onHero ? 'var(--np-on-hero)' : 'var(--np-primary)' }};">
    <svg width="{{ $size }}" height="{{ $size }}" viewBox="0 0 48 48" aria-hidden="true">
        <path d="M27.6 3.2a5.4 5.4 0 1 0 0 9.6 4.4 4.4 0 1 1 0-9.6z" style="fill: {{ $onHero ? 'var(--np-hero-accent)' : 'var(--np-accent)' }}"></path>
        <path d="M11 45V26a13 13 0 0 1 26 0v19" fill="none" stroke="currentColor" stroke-width="3.6" stroke-linecap="round"></path>
        <path d="M19 45V29.5a5 5 0 0 1 10 0V45" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" opacity="0.55"></path>
    </svg>
    @if ($wordmark ?? false)
        <span class="noor-display" style="font-size: {{ round($size * 0.62) }}px; letter-spacing: -0.5px; color: {{ $onHero ? 'var(--np-on-hero)' : 'var(--np-text)' }};">Rihla</span>
    @endif
</span>
