@extends('layouts.noor-immersive')

@section('title', __('Choose a new password').' · Rihla')

{{-- Opened from the "reset your password" email. --}}
@section('content')
<div style="position: relative; box-sizing: border-box; min-height: 100vh; padding: 20px 22px 32px; display: flex; flex-direction: column; gap: 18px;" x-data="{ show: false }">
    <section class="noor-hero-panel" style="margin: -20px -22px 0; padding-bottom: 28px; padding-left: 22px; padding-right: 22px;">
        <div style="display: flex; flex-direction: column; gap: 10px; padding-top: 8px;">
            <span class="noor-icon-tile" style="width: 56px; height: 56px; border-radius: 16px; background: var(--np-hero-fill); color: var(--np-hero-accent);"><x-app-icon name="lock" :size="26" /></span>
            <h1 class="noor-display" style="margin: 0; font-size: 32px; line-height: 1.12;">{{ __('Choose a new password') }}</h1>
            <p class="noor-hero-sub">{{ __('At least 8 characters. You\'ll use it to log in from now on.') }}</p>
        </div>
    </section>

    @include('auth.partials.status')

    <form method="POST" action="{{ route('password.update') }}" class="noor-card" style="margin: 0; border-radius: 16px; padding: 20px; display: flex; flex-direction: column; gap: 16px;">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div style="display: flex; flex-direction: column; gap: 8px;">
            <label for="reset-email" style="font-size: 13px; font-weight: 700; color: var(--np-text-muted);">{{ __('Email') }}</label>
            <div class="noor-input-row">
                <x-app-icon name="mail" :size="18" style="color: var(--np-text-muted)" />
                <input id="reset-email" name="email" type="email" autocomplete="username" required value="{{ old('email', $email) }}">
            </div>
        </div>
        <div style="display: flex; flex-direction: column; gap: 8px;">
            <label for="reset-pw" style="font-size: 13px; font-weight: 700; color: var(--np-text-muted);">{{ __('New password') }}</label>
            <div class="noor-input-row">
                <x-app-icon name="lock" :size="18" style="color: var(--np-text-muted)" />
                <input id="reset-pw" name="password" :type="show ? 'text' : 'password'" autocomplete="new-password" minlength="8" required>
                <button type="button" @click="show = !show" aria-label="{{ __('Show or hide password') }}" style="width: 40px; height: 40px; margin-right: -8px; border: none; background: transparent; color: var(--np-text-muted); display: flex; align-items: center; justify-content: center; cursor: pointer; padding: 0;">
                    <x-app-icon name="eye" :size="20" x-show="!show" />
                    <x-app-icon name="eye-off" :size="20" x-show="show" x-cloak />
                </button>
            </div>
        </div>
        <div style="display: flex; flex-direction: column; gap: 8px;">
            <label for="reset-pw2" style="font-size: 13px; font-weight: 700; color: var(--np-text-muted);">{{ __('Type it again') }}</label>
            <div class="noor-input-row">
                <x-app-icon name="lock" :size="18" style="color: var(--np-text-muted)" />
                <input id="reset-pw2" name="password_confirmation" :type="show ? 'text' : 'password'" autocomplete="new-password" minlength="8" required>
            </div>
        </div>
        <button type="submit" class="noor-btn-primary"><span>{{ __('Save new password') }}</span></button>
    </form>
</div>
@endsection
