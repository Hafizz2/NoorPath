@extends('layouts.noor-immersive')

@section('title', __('Announcements').' · Noor Path')

@section('blobs')
    <div class="noor-blob" style="left: 170px; top: -120px; width: 360px; height: 360px; background: radial-gradient(circle at 40% 40%, var(--np-gold), transparent 68%); opacity: 0.4;"></div>
    <div class="noor-blob" style="left: -170px; top: 300px; width: 380px; height: 380px; background: radial-gradient(circle at 40% 40%, var(--np-violet), transparent 68%); opacity: 0.6;"></div>
@endsection

@section('content')
<div x-data="announcementsPage()" x-init="load()" style="padding: 20px 20px 40px; display: flex; flex-direction: column; gap: 18px;">
    <div style="display: flex; align-items: center; gap: 12px;">
        <a href="{{ route('home') }}" aria-label="{{ __('Back to home') }}" class="noor-glass" style="width: 44px; height: 44px; border-radius: 16px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 5l-7 7 7 7"></path></svg>
        </a>
        <h1 class="noor-display" style="margin: 0; font-size: 24px;">{{ __('Announcements') }}</h1>
    </div>

    <template x-if="loading">
        <div style="display: flex; flex-direction: column; gap: 12px;">
            <div style="height: 90px; border-radius: 24px; background: rgba(255,255,255,0.06);" class="animate-pulse"></div>
            <div style="height: 90px; border-radius: 24px; background: rgba(255,255,255,0.06);" class="animate-pulse"></div>
        </div>
    </template>

    <template x-if="!loading && announcements.length === 0">
        <p style="text-align: center; color: var(--np-text-muted); font-size: 14px; padding: 24px 0;">{{ __('No announcements yet.') }}</p>
    </template>

    <div x-cloak x-show="!loading" class="noor-vstack">
        <template x-for="a in announcements" :key="a.id">
            <div class="noor-glass" style="border-radius: 24px; overflow: hidden;">
                <template x-if="a.image">
                    <img loading="lazy" decoding="async" :src="a.image" style="width: 100%; height: 150px; object-fit: cover; display: block;">
                </template>
                <div style="padding: 16px;">
                    <h2 style="margin: 0; font-weight: 800; font-size: 16px;" x-text="a.title"></h2>
                    <p style="margin: 6px 0 0; font-size: 14px; line-height: 1.5; color: var(--np-text-muted); white-space: pre-line;" x-text="a.caption"></p>
                </div>
            </div>
        </template>
    </div>
</div>
@endsection

@section('scripts')
<script>
    function announcementsPage() {
        return {
            announcements: [],
            loading: true,
            async load() {
                try {
                    const res = await apiFetch('/api/v1/announcements');
                    this.announcements = res.data;
                } finally {
                    this.loading = false;
                }
            },
        };
    }
</script>
@endsection
