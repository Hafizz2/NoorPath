{{--
    Navy header panel for a screen: optional back button, eyebrow, title, subtitle and action buttons.
    @include('partials.noor-hero-header', ['back' => route('home'), 'title' => __('Guides'), 'subtitle' => ..., 'flat' => true])
    'flat' => true when the next element isn't a card (e.g. filter chips), so nothing overlaps the panel.
    'actions' is extra HTML for the right side of the top row (e.g. a search button).
    'floatBack' => true keeps the back button pinned on screen while scrolling (long reading pages).
--}}
<section class="noor-hero-panel {{ ($flat ?? false) ? 'flat' : '' }}">
    @if (! empty($back) || ! empty($eyebrow) || ! empty($actions))
        <header style="display: flex; align-items: center; gap: 10px; min-height: 44px;">
            @if (! empty($back))
                @if ($floatBack ?? false)<span class="noor-float-back-spacer"></span>@endif
                <a href="{{ $back }}" class="noor-hero-btn {{ ($floatBack ?? false) ? 'noor-float-back' : '' }}" aria-label="{{ $backLabel ?? __('Back') }}"><x-app-icon name="chevron-left" :size="22" /></a>
            @endif
            <span class="noor-eyebrow" style="flex-grow: 1; min-width: 0;">{{ $eyebrow ?? '' }}</span>
            {!! $actions ?? '' !!}
        </header>
    @endif
    <div style="display: flex; flex-direction: column; gap: 6px;">
        <h1 class="noor-display" style="margin: 0; font-size: 30px; line-height: 1.15; overflow-wrap: anywhere;">{{ $title }}</h1>
        @if (! empty($subtitle))
            <p class="noor-hero-sub">{{ $subtitle }}</p>
        @endif
    </div>
</section>
