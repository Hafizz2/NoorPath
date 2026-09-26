@extends('layouts.noor-app')

@section('title', __('Mentors').' · Noor Path')

@php $navActive = 'profile'; @endphp

@section('blobs')
    <div class="noor-blob" style="left: 170px; top: -120px; width: 380px; height: 380px; background: radial-gradient(circle at 40% 40%, var(--np-emerald), transparent 68%); opacity: 0.5;"></div>
    <div class="noor-blob" style="left: -170px; top: 380px; width: 400px; height: 400px; background: radial-gradient(circle at 40% 40%, var(--np-violet), transparent 68%); opacity: 0.65;"></div>
@endsection

@section('content')
<div x-data="mentorsPage()" x-init="load()" style="display: flex; flex-direction: column; gap: 18px;">

    <div style="display: flex; align-items: center; gap: 12px;">
        <a href="{{ route('profile') }}" aria-label="{{ __('Back to profile') }}" class="noor-glass" style="width: 44px; height: 44px; border-radius: 16px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 5l-7 7 7 7"></path></svg>
        </a>
        <div style="display: flex; flex-direction: column; gap: 2px;">
            <h1 class="noor-display" style="margin: 0; font-size: 28px;">{{ __('Mentors') }}</h1>
            <span style="font-size: 14px; color: var(--np-text-muted);">{{ __('Brothers and sisters near you, happy to help.') }}</span>
        </div>
    </div>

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
            <div style="height: 120px; border-radius: 24px; background: rgba(255,255,255,0.06);" class="animate-pulse"></div>
            <div style="height: 120px; border-radius: 24px; background: rgba(255,255,255,0.06);" class="animate-pulse"></div>
        </div>
    </template>

    <template x-if="!loading && error">
        <div class="noor-glass" style="border-radius: 20px; padding: 16px; font-size: 14px; color: #FFD9E0;" x-text="error"></div>
    </template>

    <template x-if="!loading && !error && filtered.length === 0">
        <div class="noor-glass" style="border-radius: 24px; padding: 22px; text-align: center; color: var(--np-text-muted);">{{ __('No mentors listed here yet — check back soon.') }}</div>
    </template>

    <div x-cloak :style="{ display: (!loading) ? 'flex' : 'none' }" style="display: flex; flex-direction: column; gap: 12px;">
        <template x-for="m in filtered" :key="m.id">
            <article class="noor-glass" style="border-radius: 24px; padding: 16px; display: flex; flex-direction: column; gap: 12px;">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <div style="width: 46px; height: 46px; border-radius: 50%; background: radial-gradient(circle at 35% 30%, #D1FAE5, #10B981 60%, #065F46); display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 18px; color: #fff; flex-shrink: 0;" x-text="m.name.charAt(0)"></div>
                    <div style="display: flex; flex-direction: column; gap: 3px; min-width: 0;">
                        <span style="font-weight: 800; font-size: 16px;" x-text="m.name"></span>
                        <span style="font-size: 13px; color: var(--np-text-muted);" x-text="m.address ? m.city + ' · ' + m.address : m.city"></span>
                    </div>
                </div>
                <div style="display: flex; gap: 8px;">
                    <button type="button" @click="copy(m)" :aria-label="t('Copy :phone', { phone: m.phone })"
                            style="flex-grow: 1; min-width: 0; height: 46px; border-radius: 14px; border: 1px solid rgba(255,255,255,0.22); background: rgba(255,255,255,0.08); color: #fff; font-family: inherit; font-size: 15px; font-weight: 700; display: flex; align-items: center; justify-content: center; gap: 8px; cursor: pointer;">
                        <span dir="ltr" x-text="m.phone"></span>
                        <span :style="{ display: (copiedId !== m.id) ? 'flex' : 'none' }" style="display: flex; color: var(--np-text-muted);"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="9" width="12" height="12" rx="2"></rect><path d="M5 15V5a2 2 0 0 1 2-2h10"></path></svg></span>
                        <span x-show="copiedId === m.id" x-cloak style="font-size: 13px; color: var(--np-emerald-light-2);" x-text="t('Copied!')"></span>
                    </button>
                    <a :href="'tel:' + m.phone.replace(/[^0-9+]/g, '')" class="noor-gold-btn" style="width: auto; height: 46px; padding: 0 16px; border-radius: 14px; flex-shrink: 0;">
                        <span>{{ __('Call') }}</span>
                    </a>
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
