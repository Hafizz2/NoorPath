@php $navActive = $navActive ?? null; @endphp
<nav class="noor-bottom-nav noor-glass">
    <a href="{{ route('home') }}" aria-label="{{ __('Home') }}" class="noor-nav-item {{ $navActive === 'home' ? 'active' : '' }}">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 11l9-7 9 7v9a1 1 0 0 1-1 1h-5v-6h-6v6H4a1 1 0 0 1-1-1z"></path></svg>
        <span>{{ __('Home') }}</span>
    </a>
    <a href="{{ route('journey') }}" aria-label="{{ __('Journey') }}" class="noor-nav-item {{ $navActive === 'journey' ? 'active' : '' }}">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 4 3 6v14l6-2 6 2 6-2V4l-6 2z"></path><path d="M9 4v14"></path><path d="M15 6v14"></path></svg>
        <span>{{ __('Journey') }}</span>
    </a>
    <a href="{{ route('checklist') }}" aria-label="{{ __('Daily') }}" class="noor-nav-item {{ $navActive === 'daily' ? 'active' : '' }}">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="4" width="16" height="16" rx="4"></rect><path d="M8.5 12l2.5 2.5 4.5-5"></path></svg>
        <span>{{ __('Daily') }}</span>
    </a>
    <a href="{{ route('community.index') }}" aria-label="{{ __('Community') }}" class="noor-nav-item {{ $navActive === 'community' ? 'active' : '' }}">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="8" r="3.5"></circle><path d="M2.5 20a6.5 6.5 0 0 1 13 0"></path><path d="M16 4.5a3.5 3.5 0 0 1 0 7"></path><path d="M18 14a6 6 0 0 1 3.5 6"></path></svg>
        <span>{{ __('Community') }}</span>
    </a>
    <a href="{{ route('profile') }}" aria-label="{{ __('Profile') }}" class="noor-nav-item {{ $navActive === 'profile' ? 'active' : '' }}">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"></circle><path d="M4 21a8 8 0 0 1 16 0"></path></svg>
        <span>{{ __('Profile') }}</span>
    </a>
</nav>
