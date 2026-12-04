{{--
    A phone frame around an app screenshot, drawn in CSS (pages/landing):
    $kind 'ios' (Dynamic Island, home bar) or 'android' (punch-hole camera,
    gesture bar). The status bar is part of the frame, so screenshots are
    the app's screen only. $src is null when the screenshot file is missing.
--}}
<div class="lp-device lp-device--{{ $kind }}">
    <div class="lp-screen">
        <div class="lp-status" aria-hidden="true">
            <span>{{ $kind === 'ios' ? '9:41' : '12:30' }}</span>
            <span class="lp-status-icons">
                <svg viewBox="0 0 24 24" fill="currentColor"><rect x="2" y="15" width="4" height="6" rx="1"/><rect x="8" y="11" width="4" height="10" rx="1"/><rect x="14" y="7" width="4" height="14" rx="1"/><rect x="20" y="3" width="3" height="18" rx="1" opacity=".45"/></svg>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"><path d="M2 9a15 15 0 0 1 20 0"/><path d="M5.5 12.5a10 10 0 0 1 13 0"/><path d="M9 16a5 5 0 0 1 6 0"/><circle cx="12" cy="19.5" r="1" fill="currentColor"/></svg>
                <svg class="lp-battery" viewBox="0 0 30 14" fill="none"><rect x="1" y="1" width="24" height="12" rx="3.5" stroke="currentColor" stroke-opacity=".5" stroke-width="1.5"/><rect x="3" y="3" width="17" height="8" rx="2" fill="currentColor"/><rect x="26.5" y="4.5" width="2" height="5" rx="1" fill="currentColor" fill-opacity=".5"/></svg>
            </span>
        </div>
        @if ($src)
            <img src="{{ $src }}" alt="{{ $alt }}" width="390" height="798" @if (empty($eager)) loading="lazy" @endif decoding="async">
        @else
            {{-- No screenshot yet: the logo and the caption on the app's colours. --}}
            <div class="lp-screen-empty" role="img" aria-label="{{ $alt }}">
                @include('partials.rihla-logo', ['size' => 48])
                <span>{{ $alt }}</span>
            </div>
        @endif
    </div>
</div>
