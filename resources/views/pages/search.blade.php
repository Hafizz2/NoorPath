@extends('layouts.noor-app')

@section('title', __('Search').' · Rihla')

@section('content')
<div x-data="searchPage()" x-init="load()" style="display: flex; flex-direction: column; gap: 18px;">

    <section class="noor-hero-panel" style="gap: 14px;">
        <header style="display: flex; align-items: center; gap: 10px;">
            <a href="{{ route('home') }}" class="noor-hero-btn" aria-label="{{ __('Back to home') }}"><x-app-icon name="chevron-left" :size="22" /></a>
            <span class="noor-eyebrow" style="flex-grow: 1;">{{ __('Lessons, guides and daily tasks') }}</span>
        </header>
        <h1 class="noor-display" style="margin: 0; font-size: 30px;">{{ __('Search') }}</h1>
    </section>

    <div class="noor-input-row noor-card" style="height: 56px; border-radius: 16px;">
        <x-app-icon name="search" :size="20" />
        <input x-ref="input" x-model="query" @input.debounce.150ms="run()" @keydown.enter="remember()" type="search" enterkeyhint="search"
               placeholder="{{ __('e.g. wudu, ሰላት, fasting…') }}" aria-label="{{ __('Search') }}" autocomplete="off" autofocus>
        <button type="button" x-show="query" x-cloak @click="query = ''; run(); $refs.input.focus()" aria-label="{{ __('Clear search') }}"
                style="width: 36px; height: 36px; border: none; border-radius: 10px; background: var(--np-surface-2); color: var(--np-text-muted); display: flex; align-items: center; justify-content: center; cursor: pointer; flex-shrink: 0;">
            <x-app-icon name="x" :size="16" />
        </button>
    </div>

    <template x-if="loading">
        <div class="noor-vstack">
            <template x-for="i in 3" :key="i"><div class="noor-skeleton" style="height: 84px; border-radius: 16px;"></div></template>
        </div>
    </template>

    <template x-if="!loading && error">
        <div class="noor-card" style="border-radius: 16px; padding: 18px; display: flex; gap: 12px; align-items: flex-start;">
            <span style="color: var(--np-text-muted); display: flex;"><x-app-icon name="wifi-off" :size="20" /></span>
            <span style="font-size: 14px; line-height: 1.5; color: var(--np-text-muted);" x-text="error"></span>
        </div>
    </template>

    {{-- Nothing typed yet: recent searches and common topics. --}}
    <template x-if="!loading && !error && !query.trim()">
        <div style="display: flex; flex-direction: column; gap: 18px;">
            <template x-if="recent.length">
                <section style="display: flex; flex-direction: column; gap: 10px;">
                    <div style="display: flex; align-items: center; justify-content: space-between;">
                        <h2 class="noor-display" style="margin: 0; font-size: 20px;">{{ __('Recent searches') }}</h2>
                        <button type="button" @click="clearRecent()" style="border: none; background: none; color: var(--np-primary-text); font-family: inherit; font-size: 14px; font-weight: 700; cursor: pointer;">{{ __('Clear') }}</button>
                    </div>
                    <div class="noor-card" style="border-radius: 16px; padding: 4px 14px;">
                        <template x-for="r in recent" :key="r">
                            <button type="button" @click="query = r; run()" class="noor-check-row" style="min-height: 48px;">
                                <span style="display: flex; color: var(--np-text-faint);"><x-app-icon name="clock" :size="18" /></span>
                                <span style="flex-grow: 1; font-size: 15px; font-weight: 600;" x-text="r"></span>
                            </button>
                        </template>
                    </div>
                </section>
            </template>
            <section style="display: flex; flex-direction: column; gap: 10px;">
                <h2 class="noor-display" style="margin: 0; font-size: 20px;">{{ __('Popular topics') }}</h2>
                <div style="display: flex; flex-wrap: wrap; gap: 8px;">
                    @foreach ([__('Prayer'), __('Wudu'), __('Fasting'), __('Shahada'), __('Qur\'an'), __('Dua'), __('Purity'), __('Faith')] as $topic)
                        <button type="button" @click="query = @js($topic); run(); remember()" class="noor-pill-link" style="border: none; font-family: inherit; cursor: pointer; height: 38px; padding: 0 14px;">{{ $topic }}</button>
                    @endforeach
                </div>
            </section>
        </div>
    </template>

    {{-- Results, grouped. --}}
    <template x-if="!loading && !error && query.trim() && results.length">
        <div style="display: flex; flex-direction: column; gap: 18px;">
            <span style="font-size: 13px; font-weight: 700; color: var(--np-text-muted);" x-text="t(':count results', { count: results.length })"></span>
            <template x-for="group in groups" :key="group.kind">
                <section style="display: flex; flex-direction: column; gap: 10px;">
                    <h2 class="noor-eyebrow" style="margin: 0;" x-text="group.label"></h2>
                    <template x-for="r in group.items" :key="r.doc.k + r.doc.id">
                        <a :href="noorUrl(r.href)" @click="remember()" class="noor-card" style="border-radius: 16px; padding: 14px 16px; display: flex; flex-direction: column; gap: 6px;">
                            <span style="display: flex; align-items: center; gap: 10px;">
                                <span class="noor-icon-tile" style="width: 36px; height: 36px; border-radius: 10px;" x-html="noorIcon(group.icon, 18)"></span>
                                <span style="display: flex; flex-direction: column; min-width: 0; flex-grow: 1;">
                                    <span style="font-size: 16px; font-weight: 800; line-height: 1.3;" x-html="r.titleHtml"></span>
                                    <span x-show="r.doc.sub" style="font-size: 13px; color: var(--np-text-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" x-text="r.doc.sub"></span>
                                </span>
                                <span style="display: flex; color: var(--np-text-faint); flex-shrink: 0;"><x-app-icon name="chevron-right" :size="18" /></span>
                            </span>
                            <span x-show="r.snippetHtml" class="noor-search-snippet" x-html="r.snippetHtml"></span>
                        </a>
                    </template>
                </section>
            </template>
        </div>
    </template>

    <template x-if="!loading && !error && query.trim() && !results.length">
        <div class="noor-card" style="border-radius: 16px; padding: 24px 20px; display: flex; flex-direction: column; align-items: center; gap: 8px; text-align: center;">
            <span class="noor-icon-tile" style="width: 52px; height: 52px; border-radius: 16px;"><x-app-icon name="search" :size="24" /></span>
            <span class="noor-display" style="font-size: 19px;">{{ __('No results yet') }}</span>
            <span style="font-size: 14px; line-height: 1.5; color: var(--np-text-muted); max-width: 300px;">{{ __('Try a shorter word or another spelling. We note what people search for, so missing topics get added.') }}</span>
        </div>
    </template>
</div>
@endsection

@section('scripts')
<script>
    /** Full search results page ("See all" from the Ask Rihla chat). Uses noorSearchEngine. */
    function searchPage() {
        const RECENT_KEY = 'rihla-recent-searches';
        let missTimer = null;

        return {
            query: new URLSearchParams(location.search).get('q') || '',
            loading: true,
            error: '',
            results: [],
            recent: (() => { try { return JSON.parse(localStorage.getItem(RECENT_KEY)) || []; } catch (e) { return []; } })(),

            get groups() {
                return Object.entries(noorSearchEngine.kinds())
                    .map(([kind, meta]) => ({ kind, ...meta, items: this.results.filter(r => r.doc.k === kind) }))
                    .filter(g => g.items.length);
            },

            async load() {
                try {
                    await noorSearchEngine.load();
                    this.run();
                } catch (e) {
                    this.error = navigator.onLine
                        ? noorErrorMessage(e)
                        : t('Search needs the internet the first time. Connect once and it will work offline after that.');
                } finally {
                    this.loading = false;
                }
            },

            run() {
                clearTimeout(missTimer);
                this.results = noorSearchEngine.search(this.query).results;
                if (!this.results.length && this.query.trim()) {
                    const q = this.query;
                    missTimer = setTimeout(() => noorSearchEngine.reportMiss(q), 1500); // once the person stops typing
                }
            },

            remember() {
                const q = this.query.trim();
                if (q.length < 2) return;
                this.recent = [q, ...this.recent.filter(r => r !== q)].slice(0, 6);
                try { localStorage.setItem(RECENT_KEY, JSON.stringify(this.recent)); } catch (e) {}
            },

            clearRecent() {
                this.recent = [];
                try { localStorage.removeItem(RECENT_KEY); } catch (e) {}
            },
        };
    }
</script>
@endsection
