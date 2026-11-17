@extends('layouts.noor-immersive')

@section('title', __('Forgot password?').' · Rihla')

@section('content')
@php $telegram = \App\Models\Setting::support()['telegram']; @endphp
<div style="position: relative; box-sizing: border-box; min-height: 100vh; padding: 20px 22px 32px; display: flex; flex-direction: column; gap: 18px;">
    <section class="noor-hero-panel" style="margin: -20px -22px 0; padding-bottom: 28px; padding-left: 22px; padding-right: 22px;">
        <header style="display: flex; align-items: center; gap: 12px;">
            <a href="{{ route('login') }}" aria-label="{{ __('Back to log in') }}" class="noor-hero-btn"><x-app-icon name="chevron-left" :size="22" /></a>
        </header>
        <div style="display: flex; flex-direction: column; gap: 10px;">
            <span class="noor-icon-tile" style="width: 56px; height: 56px; border-radius: 16px; background: var(--np-hero-fill); color: var(--np-hero-accent);"><x-app-icon name="lock" :size="26" /></span>
            <h1 class="noor-display" style="margin: 0; font-size: 32px; line-height: 1.12;">{{ __('Forgot your password?') }}</h1>
            <p class="noor-hero-sub">{{ __('Enter the email you signed up with and we\'ll send you a link to choose a new password.') }}</p>
        </div>
    </section>

    @include('auth.partials.status')

    <form method="POST" action="{{ route('password.email') }}" class="noor-card" style="margin: 0; border-radius: 16px; padding: 20px; display: flex; flex-direction: column; gap: 16px;">
        @csrf
        <div style="display: flex; flex-direction: column; gap: 8px;">
            <label for="forgot-email" style="font-size: 13px; font-weight: 700; color: var(--np-text-muted);">{{ __('Email') }}</label>
            <div class="noor-input-row">
                <x-app-icon name="mail" :size="18" style="color: var(--np-text-muted)" />
                <input id="forgot-email" name="email" type="email" placeholder="you@example.com" autocomplete="username" required value="{{ old('email') }}">
            </div>
        </div>
        <button type="submit" class="noor-btn-primary"><span>{{ __('Send me a link') }}</span></button>
    </form>

    @if ($telegram)
    <p style="margin: 0; font-size: 14px; line-height: 1.5; text-align: center; color: var(--np-text-muted);">{{ __('No email arriving? Check your spam folder — or message our admin on Telegram and they\'ll help you.') }}</p>
    <a href="https://t.me/{{ $telegram }}" target="_blank" rel="noopener" class="noor-btn-secondary">
        <x-app-icon name="send" :size="18" />
        <span>{{ __('Message @:handle on Telegram', ['handle' => $telegram]) }}</span>
    </a>
    @endif
</div>
@endsection
