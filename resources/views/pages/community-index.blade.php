@extends('layouts.noor-app')

@section('title', __('Community').' · Rihla')

@php $navActive = 'community'; $chatFabRaised = true; /* above the new-post button */ @endphp

@section('content')
<div x-data="communityPage({{ auth()->check() ? auth()->user()->id : 'null' }})" x-init="load()" style="display: flex; flex-direction: column; gap: 18px; padding-bottom: 60px;">

    <section class="noor-hero-panel flat">
        <header style="display: flex; align-items: flex-start; gap: 12px;">
            <div style="flex-grow: 1; display: flex; flex-direction: column; gap: 4px; min-width: 0;">
                <span class="noor-eyebrow">{{ __('Stories from new Muslims') }}</span>
                <h1 class="noor-display" style="margin: 0; font-size: 32px;">{{ __('Community') }}</h1>
            </div>
            <button type="button" @click="toggleSearch()" :aria-pressed="searchOpen" aria-label="{{ __('Search posts') }}" class="noor-hero-btn">
                <x-app-icon name="search" :size="20" />
            </button>
        </header>
    </section>

    <div x-show="searchOpen" x-cloak class="noor-input-row" style="border-radius: 16px;">
        <x-app-icon name="search" :size="18" style="color: var(--np-text-muted)" />
        <input x-ref="search" x-model="query" @input.debounce.350ms="load()" @keydown.escape="toggleSearch()" type="search" placeholder="{{ __('Search stories…') }}" aria-label="{{ __('Search posts') }}">
        <button type="button" :style="{ display: (query) ? 'flex' : 'none' }" @click="query = ''; load()" aria-label="{{ __('Clear search') }}" style="width: 36px; height: 36px; border: none; background: transparent; color: var(--np-text-muted); cursor: pointer; display: flex; align-items: center; justify-content: center; padding: 0;">
            <x-app-icon name="x" :size="16" />
        </button>
    </div>

    <div class="noor-scrollbar-none" style="display: flex; gap: 8px; margin-right: -20px; overflow-x: auto;">
        <template x-for="f in filters" :key="f.id">
            <span @click="activeFilter = f.id" :style="'height:36px; padding:0 16px; border-radius:999px; display:flex; align-items:center; font-size:14px; font-weight:700; flex-shrink:0; cursor:pointer; ' + (activeFilter === f.id ? 'background:var(--np-primary); color:var(--np-on-primary);' : 'color:var(--np-text);')" :class="activeFilter === f.id ? '' : 'noor-card'" x-text="f.label"></span>
        </template>
    </div>

    <template x-if="loading">
        <div style="display: flex; flex-direction: column; gap: 14px;">
            <div style="height: 180px; border-radius: 16px; background: var(--np-surface-2);" class="animate-pulse"></div>
            <div style="height: 180px; border-radius: 16px; background: var(--np-surface-2);" class="animate-pulse"></div>
        </div>
    </template>

    <template x-if="!loading && filteredPosts.length === 0">
        <p style="text-align: center; color: var(--np-text-muted); font-size: 14px; padding: 24px 0;"><span x-text="query.trim() ? t('No stories match your search.') : t('No stories here yet. Be the first to share!')"></span></p>
    </template>

    <template x-for="post in filteredPosts" :key="post.id">
        <article class="noor-card" style="border-radius: 16px; padding: 16px; display: flex; flex-direction: column; gap: 12px;">
            <div style="display: flex; align-items: center; gap: 12px;">
                <div :style="'width:44px; height:44px; border-radius:50%; background:' + avatarGradient(post.user.id) + '; display:flex; align-items:center; justify-content:center; font-weight:800; font-size:17px; flex-shrink:0;'" x-text="post.user.name.charAt(0)"></div>
                <div style="display: flex; flex-direction: column; flex-grow: 1; min-width: 0;">
                    <span style="font-weight: 800; font-size: 15px;" x-text="post.user.name"></span>
                    <span style="font-size: 12px; color: var(--np-text-muted);" x-text="postMeta(post)"></span>
                </div>
                <span :style="{ display: (post.tag) ? 'flex' : 'none' }" style="height: 26px; padding: 0 10px; border-radius: 999px; background: var(--np-accent-soft); border: 1px solid var(--np-accent); color: var(--np-primary-text); font-size: 12px; font-weight: 700; display: flex; align-items: center;" x-text="t(post.tag)"></span>
            </div>
            {{-- Long stories: the first lines here, the whole story on its own page. --}}
            <p style="margin: 0; font-size: 15px; line-height: 1.5; white-space: pre-line; display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: 6; overflow: hidden;" x-text="post.body"></p>
            <a x-show="post.body.length > 320 || (post.body.match(/
/g) || []).length > 5" :href="noorUrl('/community/' + post.id)" style="align-self: flex-start; font-weight: 700; font-size: 14px; color: var(--np-primary-text); text-decoration: none;">{{ __('Read more') }}</a>
            <img loading="lazy" decoding="async" x-show="post.image" :src="post.image" style="width: 100%; height: 150px; object-fit: cover; border-radius: 16px; display: block;">
            <div style="display: flex; align-items: center; gap: 8px; border-top: 1px solid var(--np-border); padding-top: 10px;">
                <button type="button" @click="toggleLike(post)" :aria-pressed="post.liked_by_me" aria-label="{{ __('Like') }}" class="noor-like-btn" :class="{ liked: post.liked_by_me }">
                    <span :class="{ 'noor-like-pop': post.liked_by_me }" style="display: grid;"><x-app-icon name="heart" :size="20" ::fill="post.liked_by_me ? 'currentColor' : 'none'" /></span>
                    <span x-text="post.likes_count"></span>
                </button>
                <div style="flex-grow: 1;"></div>
                <button type="button" @click="share(post)" aria-label="{{ __('Share') }}" style="width: 40px; height: 40px; border-radius: 12px; border: none; background: var(--np-surface-2); color: var(--np-text); display: flex; align-items: center; justify-content: center; cursor: pointer; padding: 0;">
                    <x-app-icon name="share" :size="18" />
                </button>
            </div>
        </article>
    </template>

    @auth
    <button type="button" @click="composing = true" aria-label="{{ __('New post') }}" class="noor-fab">
        <x-app-icon name="plus" :size="30" />
    </button>

    <template x-if="composing">
        <div x-cloak style="position: fixed; inset: 0; z-index: 50;">
            <div @click="composing = false" style="position: absolute; inset: 0; background: var(--np-scrim);"></div>
            <div style="position: absolute; left: 0; right: 0; bottom: 0; max-width: 480px; margin: 0 auto; box-sizing: border-box; padding: 20px 20px 28px; border-radius: 16px 32px 0 0; background: var(--np-surface); border-top: 1px solid var(--np-border); display: flex; flex-direction: column; gap: 14px;">
                <div style="width: 44px; height: 5px; border-radius: 999px; background: var(--np-surface-2); align-self: center;"></div>
                <div style="display: flex; align-items: center; justify-content: space-between;">
                    <h2 class="noor-display" style="margin: 0; font-size: 20px;">{{ __('Share your story') }}</h2>
                    <button type="button" @click="composing = false" aria-label="{{ __('Close') }}" style="width: 40px; height: 40px; border-radius: 12px; border: none; background: var(--np-surface-2); color: var(--np-text); display: flex; align-items: center; justify-content: center; cursor: pointer;">
                        <x-app-icon name="x" :size="18" />
                    </button>
                </div>
                <label for="draft" style="font-size: 13px; color: var(--np-text-muted); font-weight: 600;">{{ __('What happened on your journey today?') }}</label>
                <textarea id="draft" x-model="draft" placeholder="{{ __('My first Jumu\'ah, a question about salah, a small win…') }}" style="height: 130px; box-sizing: border-box; padding: 14px; border-radius: 16px; border: 1px solid var(--np-border); background: var(--np-surface-2); color: var(--np-text); font-family: inherit; font-size: 15px; line-height: 1.5; resize: none;"></textarea>
                <div style="display: flex; gap: 8px;">
                    <template x-for="tag in ['My story','Milestone','Question']" :key="tag">
                        <span @click="draftTag = tag" :style="'height:34px; padding:0 14px; border-radius:999px; font-size:13px; font-weight:700; display:flex; align-items:center; cursor:pointer; ' + (draftTag === tag ? 'background:var(--np-primary); color:var(--np-on-primary);' : 'color:var(--np-text);')" :class="draftTag === tag ? '' : 'noor-card'" x-text="t(tag)"></span>
                    </template>
                </div>
                <button type="button" @click="submitPost()" :disabled="!draft.trim() || posting" class="noor-btn-primary" style="height: 56px; border-radius: 16px;">{{ __('Post to community') }}</button>
            </div>
        </div>
    </template>
    @endauth
</div>
@endsection

@section('scripts')
<script>
    function communityPage(myUserId) {
        return {
            posts: [],
            loading: true,
            searchOpen: false,
            query: '',
            activeFilter: 'for-you',
            filters: [
                { id: 'for-you', label: t('For you') },
                { id: 'mine', label: t('My story') },
                { id: 'Milestone', label: t('Milestones') },
                { id: 'Question', label: t('Questions') },
            ],
            composing: false,
            draft: '',
            draftTag: 'My story',
            posting: false,
            gradients: [
                'var(--np-primary-soft); color: var(--np-primary-text)',
                'radial-gradient(circle at 35% 30%, var(--np-gem), var(--np-gem) 60%, var(--np-gem))',
                'radial-gradient(circle at 35% 30%, var(--np-accent-text), var(--np-accent-text) 60%, var(--np-accent-text))',
                'radial-gradient(circle at 35% 30%, var(--np-primary-soft), var(--np-primary-soft) 60%, var(--np-primary-soft))',
            ],
            get filteredPosts() {
                if (this.activeFilter === 'for-you') return this.posts;
                if (this.activeFilter === 'mine') return this.posts.filter(p => p.user.id === myUserId);
                return this.posts.filter(p => p.tag === this.activeFilter);
            },
            async load() {
                const q = this.query.trim();
                try {
                    const res = await apiFetch('/api/v1/community/posts' + (q ? '?q=' + encodeURIComponent(q) : ''));
                    if (q === this.query.trim()) this.posts = res.data; // ignore stale responses
                } finally {
                    this.loading = false;
                }
            },
            toggleSearch() {
                this.searchOpen = !this.searchOpen;
                if (this.searchOpen) {
                    this.$nextTick(() => this.$refs.search.focus());
                } else if (this.query) {
                    this.query = '';
                    this.load();
                }
            },
            avatarGradient(userId) {
                return this.gradients[userId % this.gradients.length];
            },
            postMeta(post) {
                const since = post.user.muslim_since ? new Date(post.user.muslim_since).getFullYear() : null;
                const timeAgo = this.timeAgo(post.created_at);
                if (post.user.born_muslim) return t('Muslim since birth') + ' · ' + timeAgo;
                return since ? t('Muslim since :year', { year: since }) + ' · ' + timeAgo : timeAgo;
            },
            timeAgo(dateStr) {
                const seconds = Math.floor((Date.now() - new Date(dateStr)) / 1000);
                if (seconds < 60) return t('now');
                const mins = Math.floor(seconds / 60);
                if (mins < 60) return t(':countm', { count: mins });
                const hours = Math.floor(mins / 60);
                if (hours < 24) return t(':counth', { count: hours });
                return t(':countd', { count: Math.floor(hours / 24) });
            },
            async toggleLike(post) {
                if (post.liking) return;
                post.liking = true;
                const before = { liked: post.liked_by_me, count: post.likes_count };
                post.liked_by_me = !before.liked;
                post.likes_count += before.liked ? -1 : 1;
                try {
                    const res = await apiFetch('/api/v1/community/posts/' + post.id + '/like', { method: 'POST' });
                    post.liked_by_me = res.liked;
                    post.likes_count = before.count + (res.liked === before.liked ? 0 : (res.liked ? 1 : -1));
                } catch (e) {
                    post.liked_by_me = before.liked;
                    post.likes_count = before.count;
                    if (e.status === 401) window.location.href = noorUrl('/login');
                } finally {
                    post.liking = false;
                }
            },
            async share(post) {
                const url = noorUrl('/community/' + post.id);
                if (navigator.share) {
                    try { await navigator.share({ url }); } catch (e) { /* cancelled */ }
                } else {
                    try { await navigator.clipboard.writeText(url); } catch (e) { /* no-op */ }
                }
            },
            async submitPost() {
                const body = this.draft.trim();
                if (!body) return;
                this.posting = true;
                try {
                    const res = await apiFetch('/api/v1/community/posts', {
                        method: 'POST',
                        body: JSON.stringify({ body, tag: this.draftTag }),
                    });
                    this.posts.unshift(res.post);
                    this.draft = '';
                    this.composing = false;
                } finally {
                    this.posting = false;
                }
            },
        };
    }
</script>
@endsection
