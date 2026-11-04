@extends('layouts.noor-immersive')

@section('title', __('Announcements').' · Rihla')

@section('content')
<div x-data="announcementsPage()" x-init="load()" style="padding-bottom: 20px; display: flex; flex-direction: column; gap: 18px;">
    @include('partials.noor-hero-header', ['back' => route('home'), 'backLabel' => __('Back to home'), 'title' => __('Announcements')])

    <template x-if="loading">
        <div style="display: flex; flex-direction: column; gap: 12px;">
            <div style="height: 90px; border-radius: 16px; background: var(--np-surface-2);" class="animate-pulse"></div>
            <div style="height: 90px; border-radius: 16px; background: var(--np-surface-2);" class="animate-pulse"></div>
        </div>
    </template>

    <template x-if="!loading && announcements.length === 0">
        <p style="text-align: center; color: var(--np-text-muted); font-size: 14px; padding: 24px 0;">{{ __('No announcements yet.') }}</p>
    </template>

    <div x-cloak x-show="!loading" class="noor-vstack">
        <template x-for="a in announcements" :key="a.id">
            <div class="noor-card" style="border-radius: 16px; overflow: hidden;">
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
