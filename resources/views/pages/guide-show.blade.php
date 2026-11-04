@extends('layouts.noor-immersive')

@section('title', $guide->getTranslation('title', app()->getLocale()).' · Rihla')

@section('content')
<div x-data="guidePage({{ Js::from($guide->slug) }})" x-init="load()">

    <template x-if="loading">
        <div style="padding: 90px 22px 0; display: flex; flex-direction: column; gap: 16px;">
            <div style="height: 220px; border-radius: 16px; background: var(--np-surface-2);" class="animate-pulse"></div>
            <div style="height: 100px; border-radius: 16px; background: var(--np-surface-2);" class="animate-pulse"></div>
        </div>
    </template>

    <template x-if="!loading && error">
        <div style="padding: 90px 22px 0;"><div class="noor-card" style="border-radius: 16px; padding: 16px; color: var(--np-heart);" x-text="error"></div></div>
    </template>

    <template x-if="!loading && guide">
        <div x-cloak style="padding: 16px 22px 60px; display: flex; flex-direction: column; gap: 22px;">
            <section class="noor-hero-panel" :class="guide.content.some(b => b.type === 'hero') ? 'joined' : (guide.cover_image_url ? '' : 'flat')" style="margin-left: -22px; margin-right: -22px; margin-top: -16px; padding-left: 22px; padding-right: 22px;">
                <header style="display: flex; align-items: center; gap: 10px;">
                    <span class="noor-float-back-spacer"></span>
                    <a href="{{ route('guides.index') }}" aria-label="{{ __('Back to guides') }}" class="noor-hero-btn noor-float-back"><x-app-icon name="chevron-left" :size="22" /></a>
                    <span class="noor-eyebrow" style="flex-grow: 1; min-width: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" x-text="guide.category_label + (guide.step_count ? ' · ' + t(':count steps', { count: guide.step_count }) : '')"></span>
                </header>
                {{-- Automatic title, unless the admin added their own "Cover banner" block. --}}
                <template x-if="!guide.content.some(b => b.type === 'hero')">
                    <div style="display: flex; flex-direction: column; gap: 8px;">
                        <h1 class="noor-display" style="margin: 0; font-size: 30px; line-height: 1.15;" x-text="guide.title"></h1>
                        <p x-show="guide.summary" class="noor-hero-sub" x-text="guide.summary"></p>
                    </div>
                </template>
            </section>

            <template x-if="guide.cover_image_url && !guide.content.some(b => b.type === 'hero')">
                <img loading="lazy" decoding="async" :src="guide.cover_image_url" alt="" class="noor-card" style="width: 100%; height: 200px; object-fit: cover; border-radius: 16px; display: block; box-sizing: border-box; padding: 0;">
            </template>

            <article style="display: flex; flex-direction: column; gap: 22px;">
                @include('partials.noor-article-blocks', ['blocks' => 'guide.content', 'cover' => 'guide.cover_image_url'])
            </article>

            <a href="{{ route('guides.index') }}" class="noor-card noor-btn-secondary" style="margin-top: 8px;">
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
