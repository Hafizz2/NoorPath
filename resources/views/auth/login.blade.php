@extends('layouts.noor-immersive')

@section('title', __('Log in').' · Rihla')

@section('content')
<div style="position: relative; box-sizing: border-box; min-height: 100vh; padding: 20px 22px 28px; display: flex; flex-direction: column; gap: 18px;" x-data="{ show: false }">
    <section class="noor-hero-panel" style="margin: -20px -22px -74px; padding-left: 22px; padding-right: 22px;">
        <header style="display: flex; align-items: center; justify-content: space-between; gap: 12px;">
            @include('partials.rihla-logo', ['size' => 30, 'wordmark' => true, 'onHero' => true])
            @include('partials.noor-language-switch')
        </header>
        <div style="display: flex; flex-direction: column; gap: 6px; padding-top: 14px;">
            <span class="noor-eyebrow">{{ __('Assalamu alaikum') }}</span>
            <h1 class="noor-display" style="margin: 0; font-size: 34px; line-height: 1.1;">{{ __('Welcome back') }}</h1>
            <p class="noor-hero-sub">{{ __('Assalamu alaikum. Pick up where you stopped.') }}</p>
        </div>
    </section>

    @if ($errors->any())
        <div class="noor-card" style="border-radius: 16px; padding: 12px 14px; font-size: 13px; color: var(--np-heart);">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="noor-card" style="margin: 0; border-radius: 16px; padding: 20px; display: flex; flex-direction: column; gap: 16px;">
        @csrf
        <div style="display: flex; flex-direction: column; gap: 8px;">
            <label for="login-email" style="font-size: 13px; font-weight: 700; color: var(--np-text-muted);">{{ __('Email') }}</label>
            <div class="noor-input-row">
                <x-app-icon name="mail" :size="18" style="color: var(--np-text-muted)" />
                <input id="login-email" name="email" type="email" placeholder="you@example.com" autocomplete="username" required value="{{ old('email') }}">
            </div>
        </div>
        <div style="display: flex; flex-direction: column; gap: 8px;">
            <label for="login-pw" style="font-size: 13px; font-weight: 700; color: var(--np-text-muted);">{{ __('Password') }}</label>
            <div class="noor-input-row">
                <x-app-icon name="lock" :size="18" style="color: var(--np-text-muted)" />
                <input id="login-pw" name="password" :type="show ? 'text' : 'password'" placeholder="{{ __('Your password') }}" autocomplete="current-password" required>
                <button type="button" @click="show = !show" aria-label="{{ __('Show or hide password') }}" style="width: 40px; height: 40px; margin-right: -8px; border: none; background: transparent; color: var(--np-text-muted); display: flex; align-items: center; justify-content: center; cursor: pointer; padding: 0;">
                    <x-app-icon name="eye" :size="20" x-show="!show" />
                    <x-app-icon name="eye-off" :size="20" x-show="show" x-cloak />
                </button>
            </div>
        </div>
        <a href="{{ route('password.request') }}" style="align-self: flex-end; font-size: 14px; font-weight: 700; color: var(--np-primary-text);">{{ __('Forgot password?') }}</a>
        <button type="submit" class="noor-btn-primary"><span>{{ __('Log in') }}</span></button>
    </form>

    @if (config('services.google.enabled'))
    <div style="display: flex; align-items: center; gap: 12px; font-size: 13px; font-weight: 600; color: var(--np-text-muted);">
        <div style="flex-grow: 1; height: 1px; background: var(--np-surface-2);"></div><span>{{ __('or') }}</span><div style="flex-grow: 1; height: 1px; background: var(--np-surface-2);"></div>
    </div>

    @include('auth.partials.google-button')
    @endif

    <div style="flex-grow: 1;"></div>
    <p style="margin: 0; text-align: center; font-size: 15px; color: var(--np-text-muted);">{{ __('New to Rihla?') }} <a href="{{ route('register') }}" style="font-weight: 800; color: var(--np-primary-text);">{{ __('Create an account') }}</a></p>
    <a href="{{ route('about') }}" style="align-self: center; font-size: 14px; font-weight: 700; color: var(--np-text-muted); text-decoration: underline; text-underline-offset: 3px;">{{ __('About us') }}</a>
</div>
@endsection
