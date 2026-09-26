@extends('layouts.noor-immersive')

@section('title', $guide->getTranslation('title', app()->getLocale()).' · Noor Path')

@section('blobs')
    <div class="noor-blob" style="left: 170px; top: -120px; width: 360px; height: 360px; background: radial-gradient(circle at 40% 40%, var(--np-emerald), transparent 68%); opacity: 0.45;"></div>
    <div class="noor-blob" style="left: -170px; top: 420px; width: 380px; height: 380px; background: radial-gradient(circle at 40% 40%, var(--np-violet), transparent 68%); opacity: 0.55;"></div>
@endsection

@section('content')
<div x-data="guidePage({{ Js::from($guide->slug) }})" x-init="load()">

    <template x-if="loading">
        <div style="padding: 90px 22px 0; display: flex; flex-direction: column; gap: 16px;">
            <div style="height: 220px; border-radius: 24px; background: rgba(255,255,255,0.06);" class="animate-pulse"></div>
            <div style="height: 100px; border-radius: 24px; background: rgba(255,255,255,0.06);" class="animate-pulse"></div>
        </div>
    </template>

    <template x-if="!loading && error">
        <div style="padding: 90px 22px 0;"><div class="noor-glass" style="border-radius: 20px; padding: 16px; color: #FFD9E0;" x-text="error"></div></div>
    </template>

    <template x-if="!loading && guide">
        <div x-cloak style="padding: 16px 22px 60px; display: flex; flex-direction: column; gap: 22px;">
            <header class="noor-glass" style="position: sticky; top: 16px; height: 56px; box-sizing: border-box; padding: 0 6px; border-radius: 20px; display: flex; align-items: center; gap: 8px; overflow: hidden; z-index: 30;">
                <a href="{{ route('guides.index') }}" aria-label="{{ __('Back to guides') }}" style="width: 44px; height: 44px; border-radius: 15px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 5l-7 7 7 7"></path></svg>
                </a>
                <span style="flex-grow: 1; font-weight: 800; font-size: 15px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" x-text="guide.title"></span>
            </header>

            {{-- Automatic cover, unless the admin added their own "Cover banner" block. --}}
            <template x-if="!guide.content.some(b => b.type === 'hero')">
                <div style="position: relative; margin: 0 -22px; min-height: 120px;">
                    <template x-if="guide.cover_image_url">
                        <img loading="lazy" decoding="async" :src="guide.cover_image_url" alt="" style="width: 100%; height: 240px; object-fit: cover; display: block;">
                    </template>
                    <div :style="guide.cover_image_url ? 'position: absolute; inset: 0; background: linear-gradient(180deg, rgba(13,10,31,0.1) 0%, rgba(13,10,31,0.45) 50%, #0D0A1F 100%);' : ''"></div>
                    <div :style="(guide.cover_image_url ? 'position: absolute; left: 0; right: 0; bottom: 6px;' : 'position: relative; padding-top: 12px;') + ' box-sizing: border-box; padding-left: 22px; padding-right: 22px; display: flex; flex-direction: column; gap: 10px;'">
                        <span style="font-size: 12px; font-weight: 800; letter-spacing: 1.2px; text-transform: uppercase; color: var(--np-gold-soft);" x-text="guide.category_label + (guide.step_count ? ' · ' + t(':count steps', { count: guide.step_count }) : '')"></span>
                        <h1 class="noor-display" style="margin: 0; font-size: 32px; line-height: 1.08; letter-spacing: -0.6px;" x-text="guide.title"></h1>
                        <p x-show="guide.summary" style="margin: 0; font-size: 15px; line-height: 1.5; color: var(--np-text-muted);" x-text="guide.summary"></p>
                    </div>
                </div>
            </template>

            <article style="display: flex; flex-direction: column; gap: 22px;">
                @include('partials.noor-article-blocks', ['blocks' => 'guide.content', 'cover' => 'guide.cover_image_url'])
            </article>

            <a href="{{ route('guides.index') }}" class="noor-glass noor-glass-btn" style="margin-top: 8px;">
                <span>{{ __('More guides') }}</span>
            </a>
        </div>
    </template>
</div>
@endsection

@section('scripts')
<script>
    function guidePage(slug) {
        return {
            guide: null,
            loading: true,
            error: '',
            async load() {
                try {
                    const res = await apiFetch('/api/v1/guides/' + encodeURIComponent(slug));
                    this.guide = res.data;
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
