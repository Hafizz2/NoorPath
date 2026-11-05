@extends('layouts.noor-immersive')

@section('title', __('Offline').' · Rihla')

{{-- Shown by the service worker (public/sw.js) for a page that was never opened or downloaded while online. --}}
@section('content')
<div style="box-sizing: border-box; min-height: 100vh; padding: 32px 24px; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 18px; text-align: center;">
    @include('partials.rihla-logo', ['size' => 110])
    <span class="noor-icon-tile" style="width: 56px; height: 56px; border-radius: 18px;"><x-app-icon name="wifi-off" :size="26" /></span>
    <div style="display: flex; flex-direction: column; gap: 8px; max-width: 320px;">
        <h1 class="noor-display" style="margin: 0; font-size: 24px;">{{ __('You are offline') }}</h1>
        <p style="margin: 0; font-size: 15px; line-height: 1.5; color: var(--np-text-muted);">{{ __('This page has not been saved on your phone yet. Pages you opened before, and journeys you downloaded, still work.') }}</p>
    </div>
    <div style="display: flex; flex-direction: column; gap: 10px; width: 100%; max-width: 320px;">
        <button type="button" class="noor-btn-primary" onclick="location.reload()"><x-app-icon name="refresh" :size="18" /><span>{{ __('Try again') }}</span></button>
        <a href="{{ route('home') }}" class="noor-btn-secondary">{{ __('Back to home') }}</a>
    </div>
</div>
@endsection
