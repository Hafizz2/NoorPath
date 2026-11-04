@extends('layouts.noor-immersive')

@section('title', __('Forgot password?').' · Rihla')

@section('content')
@php $telegram = config('cms.support_telegram'); @endphp
<div style="position: relative; box-sizing: border-box; min-height: 100vh; padding: 20px 22px 32px; display: flex; flex-direction: column; gap: 22px;">
    <section class="noor-hero-panel" style="margin: -20px -22px 0; padding-bottom: 28px; padding-left: 22px; padding-right: 22px;">
        <header style="display: flex; align-items: center; gap: 12px;">
            <a href="{{ route('login') }}" aria-label="{{ __('Back to log in') }}" class="noor-hero-btn"><x-app-icon name="chevron-left" :size="22" /></a>
        </header>
        <div style="display: flex; flex-direction: column; gap: 10px;">
            <span class="noor-icon-tile" style="width: 56px; height: 56px; border-radius: 16px; background: var(--np-hero-fill); color: var(--np-hero-accent);"><x-app-icon name="lock" :size="26" /></span>
            <h1 class="noor-display" style="margin: 0; font-size: 32px; line-height: 1.12;">{{ __('Forgot your password?') }}</h1>
            <p class="noor-hero-sub">{{ __('No problem. Message our admin on Telegram with the email you signed up with, and they will reset your password for you.') }}</p>
        </div>
    </section>

    <a href="https://t.me/{{ $telegram }}" target="_blank" rel="noopener" class="noor-btn-primary">
        <x-app-icon name="send" :size="20" />
        <span>{{ __('Message @:handle on Telegram', ['handle' => $telegram]) }}</span>
    </a>

    <a href="{{ route('login') }}" class="noor-btn-secondary">{{ __('Back to log in') }}</a>
</div>
@endsection
