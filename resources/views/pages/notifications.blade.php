@extends('layouts.noor-app')

@section('title', __('Notifications').' · Rihla')

@php $navActive = 'home'; @endphp

{{-- Gifts and messages from the team (admin → Users → Give a gift / Send a message). Opening the page marks them as read. --}}
@section('content')
<div x-data="noorInbox()" x-init="load()" style="display: flex; flex-direction: column; gap: 18px;">
    <section class="noor-hero-panel" style="gap: 10px;">
        <header style="display: flex; align-items: center; gap: 10px;">
            <a href="{{ route('home') }}" class="noor-hero-btn" aria-label="{{ __('Back to home') }}"><x-app-icon name="chevron-left" :size="20" /></a>
        </header>
        <h1 class="noor-display" style="margin: 0; font-size: 30px;">{{ __('Notifications') }}</h1>
        <p style="margin: 0; font-size: 15px; color: var(--np-on-hero-muted);">{{ __('Gifts, badges and messages from the Rihla team.') }}</p>
    </section>

    <template x-if="loading">
        <div class="noor-skeleton" style="height: 96px; border-radius: 16px;"></div>
    </template>

    <template x-if="!loading && !notices.length">
        <div style="display: flex; flex-direction: column; align-items: center; gap: 10px; text-align: center; padding: 32px 12px;">
            <span class="noor-icon-tile" style="width: 56px; height: 56px; border-radius: 18px;"><x-app-icon name="bell" :size="26" /></span>
            <strong style="font-size: 16px;">{{ __('No notifications yet') }}</strong>
            <span style="font-size: 14px; color: var(--np-text-muted);">{{ __('When the team sends you a gift or a message, it shows here.') }}</span>
        </div>
    </template>

    <template x-for="notice in notices" :key="notice.id">
        <article class="noor-card" style="border-radius: 16px; padding: 16px; display: flex; gap: 14px; align-items: flex-start;" :style="notice.read ? '' : 'border: 1.5px solid var(--np-accent);'">
            <span class="noor-icon-tile" style="width: 48px; height: 48px; border-radius: 16px; flex-shrink: 0;"
                  :style="notice.kind === 'message' ? 'background: var(--np-primary-soft); color: var(--np-primary);' : 'background: var(--np-accent-soft); color: var(--np-accent-text);'"
                  x-html="noorIcon(notice.kind === 'gift' ? 'gift' : (notice.kind === 'badge' ? (notice.icon || 'award') : 'mail'), 22)"></span>
            <span style="display: flex; flex-direction: column; gap: 4px; min-width: 0;">
                <strong style="font-size: 15px;" x-text="notice.title"></strong>
                <span style="font-size: 14px; line-height: 1.5; color: var(--np-text-muted); overflow-wrap: anywhere;" x-text="notice.body"></span>
                <template x-if="notice.kind === 'gift' && notice.gems">
                    <span style="display: flex; align-items: center; gap: 6px; font-size: 13px; font-weight: 700; color: var(--np-gem);"><span x-html="noorIcon('gem', 14)"></span><span x-text="t('+:count gems added to your bag', { count: notice.gems })"></span></span>
                </template>
                <span style="font-size: 12px; color: var(--np-text-faint);" x-text="when(notice.created_at)"></span>
            </span>
        </article>
    </template>
</div>
@endsection

@section('scripts')
<script>
    function noorInbox() {
        return {
            notices: [],
            loading: true,
            async load() {
                try {
                    const answer = await apiFetch('/api/v1/me/inbox');
                    this.notices = answer.data || [];
                    if (answer.unread) apiFetch('/api/v1/me/inbox/read-all', { method: 'POST' }).catch(() => {});
                } catch (e) {}
                this.loading = false;
            },
            when(iso) {
                return new Date(iso).toLocaleString(NOOR_LOCALE === 'am' ? 'am-ET' : 'en-GB', { day: 'numeric', month: 'long', hour: '2-digit', minute: '2-digit' });
            },
        };
    }
</script>
@endsection
