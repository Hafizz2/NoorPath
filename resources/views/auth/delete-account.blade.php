@extends('layouts.noor-immersive')

@section('title', __('Delete your account').' · Rihla')

{{--
    Deleting an account. Signed in: what's deleted and a confirmation (type
    your email). Signed out: how to do it — this is also the public page app
    stores ask for. Right after deleting: a short confirmation.
--}}
@section('content')
@php
    $user = auth()->user();
    $telegram = \App\Models\Setting::support()['telegram'];
@endphp
<div style="position: relative; box-sizing: border-box; min-height: 100vh; padding: 20px 22px 32px; display: flex; flex-direction: column; gap: 18px;">
    <section class="noor-hero-panel" style="margin: -20px -22px 0; padding-bottom: 28px; padding-left: 22px; padding-right: 22px;">
        <header style="display: flex; align-items: center; gap: 12px;">
            <a href="{{ $user ? route('profile') : route('home') }}" aria-label="{{ __('Back') }}" class="noor-hero-btn"><x-app-icon name="chevron-left" :size="22" /></a>
        </header>
        <div style="display: flex; flex-direction: column; gap: 10px;">
            <h1 class="noor-display" style="margin: 0; font-size: 30px; line-height: 1.15;">{{ session('deleted') ? __('Your account has been deleted') : __('Delete your account') }}</h1>
            <p class="noor-hero-sub">
                {{ session('deleted')
                    ? __('Everything that was yours has been removed from Rihla. May Allah make your journey easy.')
                    : __('You can delete your Rihla account and everything in it at any time.') }}
            </p>
        </div>
    </section>

    @if (session('deleted'))
        <a href="{{ route('home') }}" class="noor-btn-primary">{{ __('Back to Rihla') }}</a>
    @else
        <section class="noor-card" style="border-radius: 16px; padding: 16px 18px; display: flex; flex-direction: column; gap: 10px;">
            <span style="font-weight: 800; font-size: 15px;">{{ __('What is deleted') }}</span>
            <ul style="margin: 0; padding-left: 20px; display: flex; flex-direction: column; gap: 6px; font-size: 14.5px; line-height: 1.5; color: var(--np-text-muted);">
                <li>{{ __('Your profile: name, email, phone and city') }}</li>
                <li>{{ __('Your progress: lessons, quiz scores, points, gems, badges and streak') }}</li>
                <li>{{ __('Your daily tasks and your own habits') }}</li>
                <li>{{ __('Your community stories, comments and likes') }}</li>
                <li>{{ __('Reminders on your phones') }}</li>
            </ul>
            <span style="font-size: 13.5px; line-height: 1.5; color: var(--np-text-muted);">{{ __('It happens immediately and can\'t be undone. Copies in our server backups are erased within 30 days.') }}</span>
        </section>

        @if (! $user)
            <a href="{{ route('account.delete', ['login' => 1]) }}" class="noor-btn-primary">{{ __('Log in to delete your account') }}</a>
            @if ($telegram)
                <p style="margin: 0; font-size: 14px; line-height: 1.5; color: var(--np-text-muted); text-align: center;">{{ __('Can\'t log in? Message us on Telegram from your phone number and we\'ll delete it for you.') }}</p>
                <a href="https://t.me/{{ $telegram }}" target="_blank" rel="noopener" class="noor-btn-secondary"><x-app-icon name="send" :size="18" /><span>{{ __('Message @:handle on Telegram', ['handle' => $telegram]) }}</span></a>
            @endif
        @elseif ($user->canWriteContent())
            <div class="noor-card" style="border-radius: 16px; padding: 14px 16px; font-size: 14px;">{{ __('Team accounts are removed by an admin in the admin panel.') }}</div>
        @else
            {{-- data-signs-out: the app first stops this phone's reminders and forgets saved pages. --}}
            <form method="POST" action="{{ route('account.destroy') }}" data-signs-out class="noor-card" style="margin: 0; border-radius: 16px; padding: 18px; display: flex; flex-direction: column; gap: 14px;" x-data="{ typed: '' }">
                @csrf
                <label for="delete-confirm" style="font-size: 14px; line-height: 1.5;">
                    {!! __('To confirm, type your email: :email', ['email' => '<b dir="ltr">'.e($user->email).'</b>']) !!}
                </label>
                <div class="noor-input-row">
                    <x-app-icon name="mail" :size="18" style="color: var(--np-text-muted)" />
                    <input id="delete-confirm" name="confirm" type="email" autocomplete="off" autocapitalize="off" spellcheck="false" required x-model="typed" placeholder="{{ $user->email }}">
                </div>
                @error('confirm')
                    <span role="alert" style="font-size: 13px; color: var(--np-danger);">{{ $message }}</span>
                @enderror
                <button type="submit" class="noor-btn-primary noor-btn-danger" :disabled="typed.trim().toLowerCase() !== {{ Js::from(mb_strtolower($user->email)) }}">
                    {{ __('Delete my account permanently') }}
                </button>
            </form>
            <a href="{{ route('profile') }}" class="noor-btn-secondary">{{ __('Keep my account') }}</a>
        @endif
    @endif
</div>
@endsection
