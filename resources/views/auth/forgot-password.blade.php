@extends('layouts.noor-immersive')

@section('title', __('Forgot password?').' · Noor Path')

@section('blobs')
    <div class="noor-blob" style="left: 160px; top: -140px; width: 420px; height: 420px; background: radial-gradient(circle at 40% 40%, var(--np-cyan), transparent 68%); opacity: 0.5;"></div>
    <div class="noor-blob" style="left: -180px; top: 300px; width: 400px; height: 400px; background: radial-gradient(circle at 40% 40%, var(--np-violet), transparent 68%); opacity: 0.7;"></div>
@endsection

@section('content')
@php $telegram = config('cms.support_telegram'); @endphp
<div style="position: relative; box-sizing: border-box; min-height: 100vh; padding: 20px 22px 32px; display: flex; flex-direction: column; gap: 22px;">
    <a href="{{ route('login') }}" aria-label="{{ __('Back to log in') }}" class="noor-glass" style="width: 44px; height: 44px; border-radius: 16px; display: flex; align-items: center; justify-content: center;">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 5l-7 7 7 7"></path></svg>
    </a>

    <div style="display: flex; flex-direction: column; align-items: center; gap: 16px; text-align: center; padding-top: 24px;">
        <div class="noor-glass" style="width: 76px; height: 76px; border-radius: 24px; display: flex; align-items: center; justify-content: center;">
            <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="#FFC857" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"></rect><path d="M8 11V7a4 4 0 0 1 8 0v4"></path><path d="M12 15v2"></path></svg>
        </div>
        <h1 class="noor-display" style="margin: 0; font-size: 30px; line-height: 1.1;">{{ __('Forgot your password?') }}</h1>
        <p style="margin: 0; font-size: 16px; line-height: 1.55; color: var(--np-text-muted); max-width: 320px;">{{ __('No problem. Message our admin on Telegram with the email you signed up with, and they will reset your password for you.') }}</p>
    </div>

    <a href="https://t.me/{{ $telegram }}" target="_blank" rel="noopener" class="noor-gold-btn" style="height: 58px; border-radius: 20px;">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="#1A1033" aria-hidden="true"><path d="M21.9 4.3 18.7 19.4c-.2 1-.9 1.3-1.8.8l-4.9-3.6-2.4 2.3c-.3.3-.5.5-1 .5l.3-5 9.1-8.2c.4-.4-.1-.6-.6-.2L6.2 13.1 1.4 11.6c-1-.3-1.1-1 .2-1.5L20.5 2.8c.9-.3 1.6.2 1.4 1.5z"></path></svg>
        <span>{{ __('Message @:handle on Telegram', ['handle' => $telegram]) }}</span>
    </a>

    <a href="{{ route('login') }}" class="noor-glass" style="height: 54px; border-radius: 20px; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 16px;">{{ __('Back to log in') }}</a>
</div>
@endsection
