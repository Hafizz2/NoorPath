@extends('layouts.noor-app')

@section('title', __('Community').' · Noor Path')

@php $navActive = 'community'; @endphp

@section('blobs')
    <div class="noor-blob" style="left: 170px; top: -120px; width: 360px; height: 360px; background: radial-gradient(circle at 40% 40%, var(--np-violet), transparent 68%); opacity: 0.75;"></div>
    <div class="noor-blob" style="left: -170px; top: 300px; width: 380px; height: 380px; background: radial-gradient(circle at 40% 40%, var(--np-emerald), transparent 68%); opacity: 0.55;"></div>
    <div class="noor-blob" style="left: 170px; top: 600px; width: 360px; height: 360px; background: radial-gradient(circle at 40% 40%, var(--np-cyan), transparent 68%); opacity: 0.5;"></div>
@endsection

@section('content')
<div x-data="communityPage({{ auth()->check() ? auth()->user()->id : 'null' }})" x-init="load()" style="display: flex; flex-direction: column; gap: 18px; padding-bottom: 60px;">

    <header style="display: flex; align-items: center; gap: 12px;">
        <div style="flex-grow: 1; display: flex; flex-direction: column; gap: 2px;">
            <span style="font-size: 13px; color: var(--np-text-muted); font-weight: 600;">{{ __('Stories from new Muslims') }}</span>
            <h1 class="noor-display" style="margin: 0; font-size: 30px;">{{ __('Community') }}</h1>
        </div>
        <button type="button" @click="toggleSearch()" :aria-pressed="searchOpen" aria-label="{{ __('Search posts') }}" class="noor-glass" style="width: 44px; height: 44px; border-radius: 16px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; color: #fff; padding: 0; cursor: pointer;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><path d="m20 20-4-4"></path></svg>
        </button>
    </header>

    <div x-show="searchOpen" x-cloak class="noor-input-row" style="border-radius: 18px;">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,0.7)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><path d="m20 20-3.5-3.5"></path></svg>
        <input x-ref="search" x-model="query" @input.debounce.350ms="load()" @keydown.escape="toggleSearch()" type="search" placeholder="{{ __('Search stories…') }}" aria-label="{{ __('Search posts') }}">
        <button type="button" :style="{ display: (query) ? 'flex' : 'none' }" @click="query = ''; load()" aria-label="{{ __('Clear search') }}" style="width: 36px; height: 36px; border: none; background: transparent; color: rgba(255,255,255,0.75); cursor: pointer; display: flex; align-items: center; justify-content: center; padding: 0;">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 6l12 12"></path><path d="M18 6 6 18"></path></svg>
        </button>
    </div>

    <div class="noor-scrollbar-none" style="display: flex; gap: 8px; margin-right: -20px; overflow-x: auto;">
        <template x-for="f in filters" :key="f.id">
            <span @click="activeFilter = f.id" :style="'height:36px; padding:0 16px; border-radius:999px; display:flex; align-items:center; font-size:14px; font-weight:700; flex-shrink:0; cursor:pointer; ' + (activeFilter === f.id ? 'background:#FFC857; color:#1A1033;' : 'color:#fff;')" :class="activeFilter === f.id ? '' : 'noor-glass'" x-text="f.label"></span>
        </template>
    </div>

    <template x-if="loading">
        <div style="display: flex; flex-direction: column; gap: 14px;">
            <div style="height: 180px; border-radius: 26px; background: rgba(255,255,255,0.06);" class="animate-pulse"></div>
            <div style="height: 180px; border-radius: 26px; background: rgba(255,255,255,0.06);" class="animate-pulse"></div>
        </div>
    </template>

    <template x-if="!loading && filteredPosts.length === 0">
        <p style="text-align: center; color: var(--np-text-muted); font-size: 14px; padding: 24px 0;"><span x-text="query.trim() ? t('No stories match your search.') : t('No stories here yet. Be the first to share!')"></span></p>
    </template>

    <template x-for="post in filteredPosts" :key="post.id">
        <article class="noor-glass" style="border-radius: 26px; padding: 16px; display: flex; flex-direction: column; gap: 12px;">
            <div style="display: flex; align-items: center; gap: 12px;">
                <div :style="'width:44px; height:44px; border-radius:50%; background:' + avatarGradient(post.user.id) + '; display:flex; align-items:center; justify-content:center; font-weight:800; font-size:17px; box-shadow:0 0 0 2px rgba(255,255,255,0.3); flex-shrink:0;'" x-text="post.user.name.charAt(0)"></div>
                <div style="display: flex; flex-direction: column; flex-grow: 1; min-width: 0;">
                    <span style="font-weight: 800; font-size: 15px;" x-text="post.user.name"></span>
                    <span style="font-size: 12px; color: var(--np-text-muted);" x-text="postMeta(post)"></span>
                </div>
                <span :style="{ display: (post.tag) ? 'flex' : 'none' }" style="height: 26px; padding: 0 10px; border-radius: 999px; background: rgba(255,200,87,0.16); border: 1px solid rgba(255,200,87,0.45); color: var(--np-gold-soft); font-size: 12px; font-weight: 700; display: flex; align-items: center;" x-text="t(post.tag)"></span>
            </div>
            <p style="margin: 0; font-size: 15px; line-height: 1.5;" x-text="post.body"></p>
            <img loading="lazy" decoding="async" x-show="post.image" :src="post.image" style="width: 100%; height: 150px; object-fit: cover; border-radius: 18px; display: block;">
            <div style="display: flex; align-items: center; gap: 8px; border-top: 1px solid rgba(255,255,255,0.12); padding-top: 10px;">
                <button type="button" @click="toggleLike(post)" :aria-pressed="post.liked_by_me" aria-label="{{ __('Like') }}" style="height: 40px; padding: 0 14px; border-radius: 14px; border: none; background: rgba(255,255,255,0.08); color: #fff; display: flex; align-items: center; gap: 8px; font-size: 14px; font-weight: 700; cursor: pointer;">
                    <svg width="20" height="20" viewBox="0 0 24 24" :fill="post.liked_by_me ? '#FF6B8B' : 'none'" stroke="#FF6B8B" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" x-show="post.liked_by_me"><path d="M12 21s-7-4.5-9.5-9A5.5 5.5 0 0 1 12 6a5.5 5.5 0 0 1 9.5 6c-2.5 4.5-9.5 9-9.5 9z"></path></svg>
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" x-show="!post.liked_by_me"><path d="M12 21s-7-4.5-9.5-9A5.5 5.5 0 0 1 12 6a5.5 5.5 0 0 1 9.5 6c-2.5 4.5-9.5 9-9.5 9z"></path></svg>
                    <span x-text="post.likes_count"></span>
                </button>
                <div style="flex-grow: 1;"></div>
                <button type="button" @click="share(post)" aria-label="{{ __('Share') }}" style="width: 40px; height: 40px; border-radius: 14px; border: none; background: rgba(255,255,255,0.08); color: #fff; display: flex; align-items: center; justify-content: center; cursor: pointer; padding: 0;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 12v7a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-7"></path><path d="M12 3v12"></path><path d="m7 8 5-5 5 5"></path></svg>
                </button>
            </div>
        </article>
    </template>

    @auth
    <button type="button" @click="composing = true" aria-label="{{ __('New post') }}" class="noor-fab">
        <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="#1A1033" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14"></path><path d="M5 12h14"></path></svg>
    </button>

    <template x-if="composing">
        <div x-cloak style="position: fixed; inset: 0; z-index: 50;">
            <div @click="composing = false" style="position: absolute; inset: 0; background: rgba(8,5,20,0.6); backdrop-filter: blur(4px);"></div>
            <div style="position: absolute; left: 0; right: 0; bottom: 0; max-width: 480px; margin: 0 auto; box-sizing: border-box; padding: 20px 20px 28px; border-radius: 32px 32px 0 0; background: rgba(34,28,66,0.92); backdrop-filter: blur(24px); border-top: 1px solid rgba(255,255,255,0.25); display: flex; flex-direction: column; gap: 14px;">
                <div style="width: 44px; height: 5px; border-radius: 999px; background: rgba(255,255,255,0.3); align-self: center;"></div>
                <div style="display: flex; align-items: center; justify-content: space-between;">
                    <h2 class="noor-display" style="margin: 0; font-size: 20px;">{{ __('Share your story') }}</h2>
                    <button type="button" @click="composing = false" aria-label="{{ __('Close') }}" style="width: 40px; height: 40px; border-radius: 14px; border: none; background: rgba(255,255,255,0.1); color: #fff; display: flex; align-items: center; justify-content: center; cursor: pointer;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 6l12 12"></path><path d="M18 6 6 18"></path></svg>
                    </button>
                </div>
                <label for="draft" style="font-size: 13px; color: var(--np-text-muted); font-weight: 600;">{{ __('What happened on your journey today?') }}</label>
                <textarea id="draft" x-model="draft" placeholder="{{ __('My first Jumu\'ah, a question about salah, a small win…') }}" style="height: 130px; box-sizing: border-box; padding: 14px; border-radius: 18px; border: 1px solid rgba(255,255,255,0.25); background: rgba(255,255,255,0.08); color: #fff; font-family: inherit; font-size: 15px; line-height: 1.5; resize: none;"></textarea>
                <div style="display: flex; gap: 8px;">
                    <template x-for="tag in ['My story','Milestone','Question']" :key="tag">
                        <span @click="draftTag = tag" :style="'height:34px; padding:0 14px; border-radius:999px; font-size:13px; font-weight:700; display:flex; align-items:center; cursor:pointer; ' + (draftTag === tag ? 'background:#FFC857; color:#1A1033;' : 'color:#fff;')" :class="draftTag === tag ? '' : 'noor-glass'" x-text="t(tag)"></span>
                    </template>
                </div>
                <button type="button" @click="submitPost()" :disabled="!draft.trim() || posting" class="noor-gold-btn" style="height: 56px; border-radius: 18px;">{{ __('Post to community') }}</button>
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
                'radial-gradient(circle at 35% 30%, #D1FAE5, #10B981 60%, #065F46)',
                'radial-gradient(circle at 35% 30%, #CFFAFE, #06B6D4 60%, #155E75)',
                'radial-gradient(circle at 35% 30%, #FEF3C7, #F59E0B 60%, #92400E)',
                'radial-gradient(circle at 35% 30%, #EDE9FE, #7C3AED 60%, #4C1D95)',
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
