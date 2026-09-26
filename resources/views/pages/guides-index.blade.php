@extends('layouts.noor-app')

@section('title', __('Guides').' · Noor Path')

@section('blobs')
    <div class="noor-blob" style="left: 170px; top: -120px; width: 380px; height: 380px; background: radial-gradient(circle at 40% 40%, var(--np-emerald), transparent 68%); opacity: 0.5;"></div>
    <div class="noor-blob" style="left: -170px; top: 380px; width: 400px; height: 400px; background: radial-gradient(circle at 40% 40%, var(--np-violet), transparent 68%); opacity: 0.65;"></div>
@endsection

@section('content')
<div x-data="guidesPage()" x-init="load()" style="display: flex; flex-direction: column; gap: 18px;">

    <div style="display: flex; align-items: center; gap: 12px;">
        <a href="{{ route('home') }}" aria-label="{{ __('Back to home') }}" class="noor-glass" style="width: 44px; height: 44px; border-radius: 16px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 5l-7 7 7 7"></path></svg>
        </a>
        <div style="display: flex; flex-direction: column; gap: 2px;">
            <h1 class="noor-display" style="margin: 0; font-size: 28px;">{{ __('Guides') }}</h1>
            <span style="font-size: 14px; color: var(--np-text-muted);">{{ __('Step-by-step how-tos, whenever you need them.') }}</span>
        </div>
    </div>

    <div :style="{ display: (categories.length) ? 'flex' : 'none' }" x-cloak style="display: flex; gap: 8px; overflow-x: auto; margin: 0 -16px; padding: 2px 16px 4px; scrollbar-width: none;">
        <button type="button" @click="category = ''" :style="chipStyle('')">{{ __('All') }}</button>
        <template x-for="c in usedCategories" :key="c.key">
            <button type="button" @click="category = c.key" :style="chipStyle(c.key)" x-text="c.label"></button>
        </template>
    </div>

    <template x-if="loading">
        <div style="display: flex; flex-direction: column; gap: 12px;">
            <div style="height: 96px; border-radius: 24px; background: rgba(255,255,255,0.06);" class="animate-pulse"></div>
            <div style="height: 96px; border-radius: 24px; background: rgba(255,255,255,0.06);" class="animate-pulse"></div>
            <div style="height: 96px; border-radius: 24px; background: rgba(255,255,255,0.06);" class="animate-pulse"></div>
        </div>
    </template>

    <template x-if="!loading && error">
        <div class="noor-glass" style="border-radius: 20px; padding: 16px; font-size: 14px; color: #FFD9E0;" x-text="error"></div>
    </template>

    <template x-if="!loading && !error && filtered.length === 0">
        <div class="noor-glass" style="border-radius: 24px; padding: 22px; text-align: center; color: var(--np-text-muted);">{{ __('No guides here yet — check back soon.') }}</div>
    </template>

    <div x-cloak :style="{ display: (!loading) ? 'flex' : 'none' }" style="display: flex; flex-direction: column; gap: 12px;">
        <template x-for="g in filtered" :key="g.id">
            <a :href="noorUrl('/guides/' + g.slug)" class="noor-glass" style="border-radius: 24px; padding: 12px; display: flex; align-items: center; gap: 14px;">
                <template x-if="g.cover_image_url">
                    <img loading="lazy" decoding="async" :src="g.cover_image_url" alt="" style="width: 72px; height: 72px; object-fit: cover; border-radius: 18px; flex-shrink: 0;">
                </template>
                <template x-if="!g.cover_image_url">
                    <div style="width: 72px; height: 72px; border-radius: 18px; background: linear-gradient(135deg, #10B981, #7C3AED); flex-shrink: 0; display: flex; align-items: center; justify-content: center;">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 4h6a3 3 0 0 1 3 3v13a2 2 0 0 0-2-2H4z"></path><path d="M20 4h-6a3 3 0 0 0-3 3v13a2 2 0 0 1 2-2h7z"></path></svg>
                    </div>
                </template>
                <div style="display: flex; flex-direction: column; gap: 4px; flex-grow: 1; min-width: 0;">
                    <span style="font-size: 11px; font-weight: 800; letter-spacing: 1px; text-transform: uppercase; color: var(--np-gold-soft);" x-text="g.category_label + (g.step_count ? ' · ' + t(':count steps', { count: g.step_count }) : '')"></span>
                    <span style="font-weight: 800; font-size: 16px;" x-text="g.title"></span>
                    <span x-show="g.summary" style="font-size: 13px; color: var(--np-text-muted); overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" x-text="g.summary"></span>
                </div>
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,0.6)" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex-shrink: 0;"><path d="M9 5l7 7-7 7"></path></svg>
            </a>
        </template>
    </div>
</div>
@endsection

@section('scripts')
<script>
    function guidesPage() {
        return {
            guides: [],
            categories: [],
            category: new URLSearchParams(location.search).get('category') || '',
            loading: true,
            error: '',
            get usedCategories() {
                return this.categories.filter(c => this.guides.some(g => g.category === c.key));
            },
            get filtered() {
                return this.category ? this.guides.filter(g => g.category === this.category) : this.guides;
            },
            chipStyle(key) {
                const active = this.category === key;
                return 'flex-shrink: 0; height: 36px; padding: 0 16px; border-radius: 999px; font-family: inherit; font-size: 13.5px; font-weight: 700; cursor: pointer; white-space: nowrap;'
                    + (active ? ' background: var(--np-gold); color: #1A1033; border: none;' : ' background: rgba(255,255,255,0.08); color: #fff; border: 1px solid rgba(255,255,255,0.2);');
            },
            async load() {
                try {
                    const res = await apiFetch('/api/v1/guides');
                    this.guides = res.data;
                    this.categories = res.categories;
                } catch (e) {
                    this.error = noorErrorMessage(e);
                } finally {
                    this.loading = false;
                }
            },
        };
    }
</script>
@endsection
