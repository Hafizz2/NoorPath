@extends('layouts.noor-app')

@section('title', __('Guides').' · Rihla')

@section('content')
<div x-data="guidesPage()" x-init="load()" style="display: flex; flex-direction: column; gap: 18px;">

    @include('partials.noor-hero-header', ['back' => route('home'), 'backLabel' => __('Back to home'), 'title' => __('Guides'), 'subtitle' => __('Step-by-step how-tos, whenever you need them.'), 'flat' => true])

    <div :style="{ display: (categories.length) ? 'flex' : 'none' }" x-cloak style="display: flex; gap: 8px; overflow-x: auto; margin: 0 -16px; padding: 2px 16px 4px; scrollbar-width: none;">
        <button type="button" @click="category = ''" :style="chipStyle('')">{{ __('All') }}</button>
        <template x-for="c in usedCategories" :key="c.key">
            <button type="button" @click="category = c.key" :style="chipStyle(c.key)" x-text="c.label"></button>
        </template>
    </div>

    <template x-if="loading">
        <div style="display: flex; flex-direction: column; gap: 12px;">
            <div style="height: 96px; border-radius: 16px; background: var(--np-surface-2);" class="animate-pulse"></div>
            <div style="height: 96px; border-radius: 16px; background: var(--np-surface-2);" class="animate-pulse"></div>
            <div style="height: 96px; border-radius: 16px; background: var(--np-surface-2);" class="animate-pulse"></div>
        </div>
    </template>

    <template x-if="!loading && error">
        <div class="noor-card" style="border-radius: 16px; padding: 16px; font-size: 14px; color: var(--np-heart);" x-text="error"></div>
    </template>

    <template x-if="!loading && !error && filtered.length === 0">
        <div class="noor-card" style="border-radius: 16px; padding: 22px; text-align: center; color: var(--np-text-muted);">{{ __('No guides here yet — check back soon.') }}</div>
    </template>

    <div x-cloak :style="{ display: (!loading) ? 'flex' : 'none' }" style="display: flex; flex-direction: column; gap: 12px;">
        <template x-for="g in filtered" :key="g.id">
            <a :href="noorUrl('/guides/' + g.slug)" class="noor-card" style="border-radius: 16px; padding: 12px; display: flex; align-items: center; gap: 14px;">
                <template x-if="g.cover_image_url">
                    <img loading="lazy" decoding="async" :src="g.cover_image_url" alt="" style="width: 72px; height: 72px; object-fit: cover; border-radius: 16px; flex-shrink: 0;">
                </template>
                <template x-if="!g.cover_image_url">
                    <div style="width: 72px; height: 72px; border-radius: 16px; background: var(--np-placeholder); flex-shrink: 0; display: flex; align-items: center; justify-content: center;">
                        <x-app-icon name="book-open" :size="28" style="color: var(--np-text)" />
                    </div>
                </template>
                <div style="display: flex; flex-direction: column; gap: 4px; flex-grow: 1; min-width: 0;">
                    <span style="font-size: 11px; font-weight: 800; letter-spacing: 1px; text-transform: uppercase; color: var(--np-primary-text);" x-text="g.category_label + (g.step_count ? ' · ' + t(':count steps', { count: g.step_count }) : '')"></span>
                    <span style="font-weight: 800; font-size: 16px;" x-text="g.title"></span>
                    <span x-show="g.summary" style="font-size: 13px; color: var(--np-text-muted); overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" x-text="g.summary"></span>
                </div>
                <x-app-icon name="chevron-right" :size="20" style="flex-shrink: 0; color: var(--np-text-muted)" />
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
                    + (active ? ' background: var(--np-primary); color: var(--np-on-primary); border: none;' : ' background: var(--np-surface-2); color: var(--np-text); border: 1px solid var(--np-border);');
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
