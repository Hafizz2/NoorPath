@extends('layouts.noor-immersive')

@section('title', 'Log in · Noor Path')

@section('blobs')
    <div class="noor-blob" style="left: 160px; top: -140px; width: 420px; height: 420px; background: radial-gradient(circle at 40% 40%, var(--np-emerald), transparent 68%); opacity: 0.6;"></div>
    <div class="noor-blob" style="left: -180px; top: 260px; width: 400px; height: 400px; background: radial-gradient(circle at 40% 40%, var(--np-violet), transparent 68%); opacity: 0.7;"></div>
    <div class="noor-blob" style="left: 170px; top: 620px; width: 360px; height: 360px; background: radial-gradient(circle at 40% 40%, var(--np-gold), transparent 68%); opacity: 0.3;"></div>
@endsection

@section('content')
<div style="position: absolute; left: 0; top: 0; right: 0; height: 330px;">
    <img src="{{ asset('images/noor/faith.svg') }}" alt="" style="width: 100%; height: 330px; object-fit: cover; display: block; opacity: 0.55;">
    <div style="position: absolute; inset: 0; background: linear-gradient(180deg, rgba(13,10,31,0) 0%, rgba(13,10,31,0.4) 55%, #0D0A1F 100%);"></div>
</div>

<div style="position: relative; box-sizing: border-box; min-height: 100vh; padding: 64px 22px 28px; display: flex; flex-direction: column; gap: 22px;" x-data="{ show: false }">
    <div style="display: flex; flex-direction: column; align-items: center; gap: 14px; text-align: center;">
        <div class="noor-glass" style="width: 68px; height: 68px; border-radius: 22px; display: flex; align-items: center; justify-content: center;">
            <svg width="41" height="41" viewBox="0 0 40 40" aria-hidden="true"><rect x="8" y="8" width="24" height="24" rx="3" fill="#FFC857"></rect><rect x="8" y="8" width="24" height="24" rx="3" fill="#FFC857" transform="rotate(45 20 20)"></rect><circle cx="20" cy="20" r="7" fill="#0D0A1F"></circle><circle cx="20" cy="20" r="3" fill="#34D399"></circle></svg>
        </div>
        <div style="display: flex; flex-direction: column; gap: 6px;">
            <h1 class="noor-display" style="margin: 0; font-size: 34px;">Welcome back</h1>
            <p style="margin: 0; font-size: 16px; color: var(--np-text-muted);">Assalamu alaikum. Pick up where you stopped.</p>
        </div>
    </div>

    @if ($errors->any())
        <div class="noor-glass" style="border-radius: 16px; padding: 12px 14px; font-size: 13px; color: #FFD9E0;">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="noor-glass" style="margin: 0; border-radius: 28px; padding: 20px; display: flex; flex-direction: column; gap: 16px;">
        @csrf
        <div style="display: flex; flex-direction: column; gap: 8px;">
            <label for="login-email" style="font-size: 13px; font-weight: 700; color: rgba(255,255,255,0.8);">Email or phone</label>
            <div class="noor-input-row">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,0.7)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="3"></rect><path d="m4 7 8 6 8-6"></path></svg>
                <input id="login-email" name="email" type="email" placeholder="you@example.com" autocomplete="username" required value="{{ old('email') }}">
            </div>
        </div>
        <div style="display: flex; flex-direction: column; gap: 8px;">
            <label for="login-pw" style="font-size: 13px; font-weight: 700; color: rgba(255,255,255,0.8);">Password</label>
            <div class="noor-input-row">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,0.7)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"></rect><path d="M8 11V7a4 4 0 0 1 8 0v4"></path></svg>
                <input id="login-pw" name="password" :type="show ? 'text' : 'password'" placeholder="Your password" autocomplete="current-password" required>
                <button type="button" @click="show = !show" aria-label="Show or hide password" style="width: 40px; height: 40px; margin-right: -8px; border: none; background: transparent; color: rgba(255,255,255,0.75); display: flex; align-items: center; justify-content: center; cursor: pointer; padding: 0;">
                    <svg x-show="!show" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                    <svg x-show="show" x-cloak width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3l18 18"></path><path d="M10.6 5.1A10.8 10.8 0 0 1 12 5c6.5 0 10 7 10 7a17 17 0 0 1-3 3.9"></path><path d="M6.6 6.6A17 17 0 0 0 2 12s3.5 7 10 7a10 10 0 0 0 5.4-1.6"></path><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"></path></svg>
                </button>
            </div>
        </div>
        <a href="#" style="align-self: flex-end; font-size: 14px; font-weight: 700; color: var(--np-gold-soft);">Forgot password?</a>
        <button type="submit" class="noor-gold-btn"><span>Log in</span></button>
    </form>

    <div style="display: flex; align-items: center; gap: 12px; font-size: 13px; font-weight: 600; color: var(--np-text-muted);">
        <div style="flex-grow: 1; height: 1px; background: rgba(255,255,255,0.18);"></div><span>or</span><div style="flex-grow: 1; height: 1px; background: rgba(255,255,255,0.18);"></div>
    </div>

    <div style="display: flex; flex-direction: column; gap: 10px;">
        <button type="button" class="noor-glass noor-glass-btn">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="7" y="2.5" width="10" height="19" rx="2.5"></rect><path d="M11 18h2"></path></svg>
            <span>Continue with phone number</span>
        </button>
        <button type="button" class="noor-glass noor-glass-btn">
            <span style="width: 22px; height: 22px; border-radius: 50%; background: #ffffff; color: var(--np-ink); display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 13px;">G</span>
            <span>Continue with Google</span>
        </button>
    </div>

    <div style="flex-grow: 1;"></div>
    <p style="margin: 0; text-align: center; font-size: 15px; color: var(--np-text-muted);">New to Noor Path? <a href="{{ route('register') }}" style="font-weight: 800; color: var(--np-gold-soft);">Create an account</a></p>
</div>
@endsection
