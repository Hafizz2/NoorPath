@extends('layouts.noor-app')

@section('title', __('Mentors').' · Rihla')

@php $navActive = 'profile'; @endphp

@section('content')
<div x-data="mentorsPage()" x-init="load()" style="display: flex; flex-direction: column; gap: 18px;">

    @include('partials.noor-hero-header', ['back' => route('profile'), 'backLabel' => __('Back to profile'), 'title' => __('Mentors'), 'subtitle' => __('Brothers and sisters near you, happy to help.')])

    <div :style="{ display: (cities.length > 1) ? 'block' : 'none' }" x-cloak>
        @include('partials.noor-picker', [
            'title' => __('City'),
            'model' => 'city',
            'optionsExpr' => "() => [{ value: '', label: t('All cities') }, ...cities.map(c => ({ value: c.id, label: c.name }))]",
            'searchable' => true,
            'icon' => 'pin',
        ])
    </div>

    <template x-if="loading">
        <div style="display: flex; flex-direction: column; gap: 12px;">
            <div style="height: 120px; border-radius: 16px; background: var(--np-surface-2);" class="animate-pulse"></div>
            <div style="height: 120px; border-radius: 16px; background: var(--np-surface-2);" class="animate-pulse"></div>
        </div>
    </template>

    <template x-if="!loading && error">
        <div class="noor-card" style="border-radius: 16px; padding: 16px; font-size: 14px; color: var(--np-heart);" x-text="error"></div>
    </template>

    <template x-if="!loading && !error && filtered.length === 0">
        <div class="noor-card" style="border-radius: 16px; padding: 22px; text-align: center; color: var(--np-text-muted);">{{ __('No mentors listed here yet — check back soon.') }}</div>
    </template>

    <div x-cloak :style="{ display: (!loading) ? 'flex' : 'none' }" style="display: flex; flex-direction: column; gap: 12px;">
        <template x-for="m in filtered" :key="m.id">
            <article class="noor-card" style="border-radius: 16px; padding: 16px; display: flex; flex-direction: column; gap: 12px;">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <div style="width: 46px; height: 46px; border-radius: 50%; background: var(--np-primary-soft); color: var(--np-primary-text); display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 18px; color: var(--np-text); flex-shrink: 0;" x-text="m.name.charAt(0)"></div>
                    <div style="display: flex; flex-direction: column; gap: 3px; min-width: 0;">
                        <span style="font-weight: 800; font-size: 16px;" x-text="m.name"></span>
                        <span style="font-size: 13px; color: var(--np-text-muted);" x-text="m.address ? m.city + ' · ' + m.address : m.city"></span>
                    </div>
                </div>
                <button type="button" @click="copy(m)" :aria-label="t('Copy :phone', { phone: m.phone })"
                        style="width: 100%; min-width: 0; height: 46px; border-radius: 12px; border: 1px solid var(--np-border); background: var(--np-surface-2); color: var(--np-text); font-family: inherit; font-size: 15px; font-weight: 700; display: flex; align-items: center; justify-content: center; gap: 8px; cursor: pointer;">
                        <span dir="ltr" x-text="m.phone"></span>
                        <span :style="{ display: (copiedId !== m.id) ? 'flex' : 'none' }" style="display: flex; color: var(--np-text-muted);"><x-app-icon name="copy" :size="16" /></span>
                        <span x-show="copiedId === m.id" x-cloak style="font-size: 13px; color: var(--np-primary-text);" x-text="t('Copied!')"></span>
                </button>
                <div style="display: flex; gap: 8px;">
                    <a :href="'tel:' + m.phone.replace(/[^0-9+]/g, '')" class="noor-btn-primary" style="flex: 1 1 0; height: 46px; padding: 0 12px; border-radius: 12px; gap: 8px;">
                        <x-app-icon name="phone" :size="18" /><span>{{ __('Call') }}</span>
                    </a>
                    {{-- Opens the Telegram app on the mentor's chat (in-app chat comes later). --}}
                    <template x-if="m.telegram_url">
                        <a :href="m.telegram_url" target="_blank" rel="noopener" :aria-label="t('Message :name on Telegram', { name: m.name })"
                           class="noor-btn-primary noor-btn-telegram" style="flex: 1 1 0; height: 46px; padding: 0 12px; border-radius: 12px; gap: 8px;">
                            <x-app-icon name="send" :size="18" /><span>Telegram</span>
                        </a>
                    </template>
                </div>
            </article>
        </template>
    </div>
</div>
@endsection

@section('scripts')
<script>
    function mentorsPage() {
        return {
            mentors: [],
            cities: [],
            city: '',
            copiedId: null,
            loading: true,
            error: '',
            get filtered() {
                return this.city ? this.mentors.filter(m => m.city_id == this.city) : this.mentors;
            },
            async load() {
                try {
                    const res = await apiFetch('/api/v1/mentors');
                    this.mentors = res.data;
                    this.cities = res.cities;
                    // Start on the user's own city when mentors are listed there.
                    const mine = {{ Js::from(auth()->user()->city_id) }};
                    if (mine && this.cities.some(c => c.id === mine)) this.city = String(mine);
                } catch (e) {
                    this.error = noorErrorMessage(e);
                } finally {
                    this.loading = false;
                }
            },
            async copy(mentor) {
                try {
                    await navigator.clipboard.writeText(mentor.phone);
                } catch (e) {
                    // navigator.clipboard needs HTTPS; fall back for plain-http hosts.
                    const input = document.createElement('textarea');
                    input.value = mentor.phone;
                    document.body.appendChild(input);
                    input.select();
                    document.execCommand('copy');
                    input.remove();
                }
                this.copiedId = mentor.id;
                setTimeout(() => { if (this.copiedId === mentor.id) this.copiedId = null; }, 2000);
            },
        };
    }
</script>
@endsection
