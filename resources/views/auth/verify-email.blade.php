@extends('layouts.noor-immersive')

@section('title', __('Confirm your email').' · Rihla')

{{-- "Check your inbox" — shown when confirming the email is required (cms.require_verified_email). --}}
@section('content')
<div style="position: relative; box-sizing: border-box; min-height: 100vh; padding: 20px 22px 32px; display: flex; flex-direction: column; gap: 18px;">
    <section class="noor-hero-panel" style="margin: -20px -22px 0; padding-bottom: 28px; padding-left: 22px; padding-right: 22px;">
        <div style="display: flex; flex-direction: column; gap: 10px; padding-top: 8px;">
            <span class="noor-icon-tile" style="width: 56px; height: 56px; border-radius: 16px; background: var(--np-hero-fill); color: var(--np-hero-accent);"><x-app-icon name="mail" :size="26" /></span>
            <h1 class="noor-display" style="margin: 0; font-size: 32px; line-height: 1.12;">{{ __('Confirm your email') }}</h1>
            <p class="noor-hero-sub">{{ __('We sent a link to :email. Open it to start your journey.', ['email' => auth()->user()->email]) }}</p>
        </div>
    </section>

    @include('auth.partials.status')

    <form method="POST" action="{{ route('verification.send') }}" style="margin: 0;">
        @csrf
        <button type="submit" class="noor-btn-primary"><span>{{ __('Send the link again') }}</span></button>
    </form>
    <p style="margin: 0; font-size: 14px; line-height: 1.5; text-align: center; color: var(--np-text-muted);">{{ __('Not in your inbox? Check the spam folder.') }}</p>

    {{-- A typo in the email is common; fix it here and get a new link. --}}
    <details class="noor-faq" @if ($errors->has('email')) open @endif>
        <summary><span>{{ __('Wrong email? Change it') }}</span><x-app-icon name="chevron-down" :size="18" /></summary>
        <form method="POST" action="{{ route('verification.change') }}" style="margin: 0; padding: 0 16px 16px; display: flex; flex-direction: column; gap: 12px;">
            @csrf
            <div class="noor-input-row">
                <x-app-icon name="mail" :size="18" style="color: var(--np-text-muted)" />
                <input name="email" type="email" autocomplete="email" required value="{{ old('email') }}" placeholder="you@example.com">
            </div>
            <button type="submit" class="noor-btn-secondary"><span>{{ __('Save and send the link') }}</span></button>
        </form>
    </details>
    <form method="POST" action="{{ route('logout') }}" style="margin: 0; align-self: center;">
        @csrf
        <button type="submit" style="border: 0; background: none; padding: 10px; font: inherit; font-size: 14px; font-weight: 700; color: var(--np-text-muted); text-decoration: underline; cursor: pointer;">{{ __('Log out') }}</button>
    </form>
</div>
@endsection
