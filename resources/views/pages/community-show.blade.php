@extends('layouts.noor-immersive')

@section('title', __('Story').' · Rihla')

@section('content')
<div x-data="communityShowPage({{ $postId }}, {{ auth()->check() ? 'true' : 'false' }})" x-init="load()" style="padding: 20px 20px 40px; display: flex; flex-direction: column; gap: 18px;">
    <div style="display: flex; align-items: center; gap: 12px;">
        <a href="{{ route('community.index') }}" aria-label="{{ __('Back to community') }}" class="noor-card" style="width: 44px; height: 44px; border-radius: 12px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
            <x-app-icon name="chevron-left" :size="20" />
        </a>
        <h1 class="noor-display" style="margin: 0; font-size: 22px;">{{ __('Story') }}</h1>
    </div>

    <template x-if="loading">
        <div style="height: 160px; border-radius: 16px; background: var(--np-surface-2);" class="animate-pulse"></div>
    </template>

    <template x-if="!loading && post">
        <div x-cloak style="display: flex; flex-direction: column; gap: 18px;">
            <article class="noor-card" style="border-radius: 16px; padding: 16px; display: flex; flex-direction: column; gap: 12px;">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <div style="width: 44px; height: 44px; border-radius: 50%; background: var(--np-primary-soft); color: var(--np-primary-text); display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 17px; flex-shrink: 0;" x-text="post.user.name.charAt(0)"></div>
                    <div style="display: flex; flex-direction: column; flex-grow: 1; min-width: 0;">
                        <span style="font-weight: 800; font-size: 15px;" x-text="post.user.name"></span>
                        <span style="font-size: 12px; color: var(--np-text-muted);" x-text="postMeta()"></span>
                    </div>
                    <span :style="{ display: (post.tag) ? 'flex' : 'none' }" style="height: 26px; padding: 0 10px; border-radius: 999px; background: var(--np-accent-soft); border: 1px solid var(--np-accent); color: var(--np-primary-text); font-size: 12px; font-weight: 700; display: flex; align-items: center;" x-text="post.tag"></span>
                </div>
                <p style="margin: 0; font-size: 15px; line-height: 1.55; white-space: pre-line;" x-text="post.body"></p>
                <img loading="lazy" decoding="async" x-show="post.image" :src="post.image" style="width: 100%; height: 180px; object-fit: cover; border-radius: 16px; display: block;">
                <div style="display: flex; align-items: center; gap: 8px; border-top: 1px solid var(--np-border); padding-top: 10px;">
                    <button type="button" @click="toggleLike()" :disabled="!isAuthed" :aria-pressed="post.liked_by_me" aria-label="{{ __('Like') }}" style="height: 40px; padding: 0 14px; border-radius: 12px; border: none; background: var(--np-surface-2); color: var(--np-text); display: flex; align-items: center; gap: 8px; font-size: 14px; font-weight: 700; cursor: pointer;">
                        <x-app-icon name="heart" :size="20" ::fill="post.liked_by_me ? 'currentColor' : 'none'" style="color: var(--np-heart)" />
                        <span x-text="post.likes_count"></span>
                    </button>
                </div>
            </article>

            <template x-if="!isAuthed">
                <div class="noor-card" style="border-radius: 16px; padding: 14px; font-size: 14px; color: var(--np-primary-text);">
                    {!! __(':login to like this story.', ['login' => '<a href="'.e(route('login')).'" style="font-weight: 800; text-decoration: underline;">'.e(__('Log in')).'</a>']) !!}
                </div>
            </template>
        </div>
    </template>
</div>
@endsection

@section('scripts')
<script>
    function communityShowPage(postId, isAuthed) {
        return {
            post: null,
            loading: true,
            isAuthed,
            async load() {
                try {
                    const res = await apiFetch('/api/v1/community/posts/' + postId);
                    this.post = res.data;
                } finally {
                    this.loading = false;
                }
            },
            postMeta() {
                const since = this.post.user.muslim_since ? new Date(this.post.user.muslim_since).getFullYear() : null;
                return since ? t('Muslim since :year', { year: since }) : '';
            },
            async toggleLike() {
                if (this.post.liking) return;
                this.post.liking = true;
                const before = { liked: this.post.liked_by_me, count: this.post.likes_count };
                this.post.liked_by_me = !before.liked;
                this.post.likes_count += before.liked ? -1 : 1;
                try {
                    const res = await apiFetch('/api/v1/community/posts/' + postId + '/like', { method: 'POST' });
                    this.post.liked_by_me = res.liked;
                    this.post.likes_count = before.count + (res.liked === before.liked ? 0 : (res.liked ? 1 : -1));
                } catch (e) {
                    this.post.liked_by_me = before.liked;
                    this.post.likes_count = before.count;
                    if (e.status === 401) window.location.href = noorUrl('/login');
                } finally {
                    this.post.liking = false;
                }
            },
        };
    }
</script>
@endsection
