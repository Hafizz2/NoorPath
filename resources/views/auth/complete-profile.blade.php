@extends('layouts.noor-immersive')

@section('title', __('A few details').' · Rihla')

@php $user = auth()->user(); $editing = $editing ?? false; @endphp

@section('content')
<div style="position: relative; box-sizing: border-box; min-height: 100vh; padding: 20px 22px 32px; display: flex; flex-direction: column; gap: 18px;"
     x-data="{ stage: {{ Js::from(old('journey_stage', $user->journey_stage ?? 'new')) }} }">
    <section class="noor-hero-panel" style="margin: -20px -22px -74px; padding-left: 22px; padding-right: 22px;">
        @if ($editing)
            <header style="display: flex; align-items: center; gap: 10px;">
                <a href="{{ route('profile') }}" class="noor-hero-btn" aria-label="{{ __('Back to profile') }}"><x-app-icon name="chevron-left" :size="22" /></a>
                <span class="noor-eyebrow">{{ __('Profile') }}</span>
            </header>
        @endif
        <div style="display: flex; flex-direction: column; gap: 6px; padding-top: 12px;">
            @unless ($editing)<span class="noor-eyebrow">{{ __('Assalamu alaikum') }}</span>@endunless
            <h1 class="noor-display" style="margin: 0; font-size: 34px; line-height: 1.1;">{{ $editing ? __('Edit my details') : ($user->name ? strtok($user->name, ' ') : __('Welcome')) }}</h1>
            <p class="noor-hero-sub">{{ __('A few details so we can guide you better. This stays private.') }}</p>
        </div>
    </section>

    @if ($errors->any())
        <div class="noor-card" style="border-radius: 16px; padding: 12px 14px; font-size: 13px; color: var(--np-heart);">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ $editing ? route('profile.update') : route('profile.complete.store') }}" style="display: flex; flex-direction: column; gap: 20px;">
        @csrf
        <input type="hidden" name="journey_stage" x-bind:value="stage">

        <div class="noor-card" style="margin: 0; border-radius: 16px; padding: 20px; display: flex; flex-direction: column; gap: 16px;">
            <div style="display: flex; flex-direction: column; gap: 8px;">
                <label for="cp-name" style="font-size: 13px; font-weight: 700; color: var(--np-text-muted);">{{ __('Full name') }}</label>
                <div class="noor-input-row">
                    <x-app-icon name="user" :size="18" style="color: var(--np-text-muted)" />
                    <input id="cp-name" name="name" type="text" placeholder="{{ __('Your full name') }}" autocomplete="name" required value="{{ old('name', $user->name) }}">
                </div>
            </div>
            @include('auth.partials.profile-fields')
        </div>

        @if ($user->muslim_since === null)
            <fieldset style="margin: 0; padding: 0; border: none; display: flex; flex-direction: column; gap: 10px;">
                <legend class="noor-display" style="margin-bottom: 12px; padding: 0; font-size: 19px;">{{ __('Where are you on your journey?') }}</legend>
                @foreach ([
                    ['id' => 'new', 'title' => __('I just took my shahada'), 'sub' => __('Start from the very first steps')],
                    ['id' => 'learning', 'title' => __('I am learning about Islam'), 'sub' => __('Explore at your own pace')],
                    ['id' => 'while', 'title' => __('I have been Muslim a while'), 'sub' => __('Fill in the gaps you missed')],
                ] as $o)
                    <button type="button" @click="stage = '{{ $o['id'] }}'" :aria-pressed="stage === '{{ $o['id'] }}'"
                            :style="'display: flex; align-items: center; gap: 12px; width: 100%; min-height: 60px; padding: 8px 14px; border-radius: 16px; color: var(--np-text); text-align: left; cursor: pointer;' + (stage === '{{ $o['id'] }}' ? ' background: var(--np-primary-soft); border: 2px solid var(--np-primary);' : ' background: var(--np-surface-2); border: 1px solid var(--np-border);')">
                        <span :style="'width: 22px; height: 22px; border-radius: 50%; box-sizing: border-box; flex-shrink: 0; border: 2px solid ' + (stage === '{{ $o['id'] }}' ? 'var(--np-primary); background: var(--np-primary); box-shadow: inset 0 0 0 3px var(--np-surface);' : 'var(--np-border);')"></span>
                        <span style="display: flex; flex-direction: column; gap: 2px;"><span style="font-size: 15px; font-weight: 700;">{{ $o['title'] }}</span><span style="font-size: 13px; color: var(--np-text-muted);">{{ $o['sub'] }}</span></span>
                    </button>
                @endforeach
            </fieldset>
        @endif

        <button type="submit" class="noor-btn-primary"><span>{{ $editing ? __('Save') : __('Continue') }}</span></button>
    </form>

    @unless ($editing)
    <form method="POST" action="{{ route('logout') }}" style="margin: 0; text-align: center;">
        @csrf
        <button type="submit" style="border: none; background: transparent; color: var(--np-text-muted); font-size: 14px; font-weight: 600; cursor: pointer;">{{ __('Not you? Log out') }}</button>
    </form>
    @endunless
</div>
@endsection
