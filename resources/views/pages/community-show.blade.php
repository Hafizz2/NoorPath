@extends('layouts.noor-immersive')

@section('title', __('Story').' · Noor Path')

@section('blobs')
    <div class="noor-blob" style="left: 170px; top: -120px; width: 360px; height: 360px; background: radial-gradient(circle at 40% 40%, var(--np-violet), transparent 68%); opacity: 0.6;"></div>
    <div class="noor-blob" style="left: -170px; top: 300px; width: 380px; height: 380px; background: radial-gradient(circle at 40% 40%, var(--np-emerald), transparent 68%); opacity: 0.5;"></div>
@endsection

@section('content')
<div x-data="communityShowPage({{ $postId }}, {{ auth()->check() ? 'true' : 'false' }})" x-init="load()" style="padding: 20px 20px 40px; display: flex; flex-direction: column; gap: 18px;">
    <div style="display: flex; align-items: center; gap: 12px;">
        <a href="{{ route('community.index') }}" aria-label="{{ __('Back to community') }}" class="noor-glass" style="width: 44px; height: 44px; border-radius: 16px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 5l-7 7 7 7"></path></svg>
        </a>
        <h1 class="noor-display" style="margin: 0; font-size: 22px;">{{ __('Story') }}</h1>
    </div>

    <template x-if="loading">
        <div style="height: 160px; border-radius: 26px; background: rgba(255,255,255,0.06);" class="animate-pulse"></div>
    </template>

    <template x-if="!loading && post">
        <div x-cloak style="display: flex; flex-direction: column; gap: 18px;">
            <article class="noor-glass" style="border-radius: 26px; padding: 16px; display: flex; flex-direction: column; gap: 12px;">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <div style="width: 44px; height: 44px; border-radius: 50%; background: radial-gradient(circle at 35% 30%, #D1FAE5, #10B981 60%, #065F46); display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 17px; box-shadow: 0 0 0 2px rgba(255,255,255,0.3); flex-shrink: 0;" x-text="post.user.name.charAt(0)"></div>
                    <div style="display: flex; flex-direction: column; flex-grow: 1; min-width: 0;">
                        <span style="font-weight: 800; font-size: 15px;" x-text="post.user.name"></span>
                        <span style="font-size: 12px; color: var(--np-text-muted);" x-text="postMeta()"></span>
                    </div>
                    <span :style="{ display: (post.tag) ? 'flex' : 'none' }" style="height: 26px; padding: 0 10px; border-radius: 999px; background: rgba(255,200,87,0.16); border: 1px solid rgba(255,200,87,0.45); color: var(--np-gold-soft); font-size: 12px; font-weight: 700; display: flex; align-items: center;" x-text="post.tag"></span>
                </div>
                <p style="margin: 0; font-size: 15px; line-height: 1.55; white-space: pre-line;" x-text="post.body"></p>
                <img loading="lazy" decoding="async" x-show="post.image" :src="post.image" style="width: 100%; height: 180px; object-fit: cover; border-radius: 18px; display: block;">
                <div style="display: flex; align-items: center; gap: 8px; border-top: 1px solid rgba(255,255,255,0.12); padding-top: 10px;">
                    <button type="button" @click="toggleLike()" :disabled="!isAuthed" :aria-pressed="post.liked_by_me" aria-label="{{ __('Like') }}" style="height: 40px; padding: 0 14px; border-radius: 14px; border: none; background: rgba(255,255,255,0.08); color: #fff; display: flex; align-items: center; gap: 8px; font-size: 14px; font-weight: 700; cursor: pointer;">
                        <svg width="20" height="20" viewBox="0 0 24 24" :fill="post.liked_by_me ? '#FF6B8B' : 'none'" stroke="#FF6B8B" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-7-4.5-9.5-9A5.5 5.5 0 0 1 12 6a5.5 5.5 0 0 1 9.5 6c-2.5 4.5-9.5 9-9.5 9z"></path></svg>
                        <span x-text="post.likes_count"></span>
                    </button>
                </div>
            </article>

            <template x-if="!isAuthed">
                <div class="noor-glass" style="border-radius: 16px; padding: 14px; font-size: 14px; color: var(--np-gold-soft);">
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
