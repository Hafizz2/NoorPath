@php $navActive = $navActive ?? null; @endphp
<nav class="noor-bottom-nav">
    <a href="{{ route('home') }}" aria-label="{{ __('Home') }}" class="noor-nav-item {{ $navActive === 'home' ? 'active' : '' }}">
        <x-app-icon name="home" :size="22" />
        <span>{{ __('Home') }}</span>
    </a>
    <a href="{{ route('journey') }}" aria-label="{{ __('Journey') }}" class="noor-nav-item {{ $navActive === 'journey' ? 'active' : '' }}">
        <x-app-icon name="map" :size="22" />
        <span>{{ __('Journey') }}</span>
    </a>
    <a href="{{ route('checklist') }}" aria-label="{{ __('Daily') }}" class="noor-nav-item {{ $navActive === 'daily' ? 'active' : '' }}">
        <x-app-icon name="square-check" :size="22" />
        <span>{{ __('Daily') }}</span>
    </a>
    <a href="{{ route('community.index') }}" aria-label="{{ __('Community') }}" class="noor-nav-item {{ $navActive === 'community' ? 'active' : '' }}">
        <x-app-icon name="users" :size="22" />
        <span>{{ __('Community') }}</span>
    </a>
    <a href="{{ route('profile') }}" aria-label="{{ __('Profile') }}" class="noor-nav-item {{ $navActive === 'profile' ? 'active' : '' }}">
        <x-app-icon name="user" :size="22" />
        <span>{{ __('Profile') }}</span>
    </a>
</nav>
