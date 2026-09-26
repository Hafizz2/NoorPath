@extends('layouts.noor-app')

@section('title', __('Courses').' · Noor Path')

@php $navActive = 'journey'; @endphp

@section('blobs')
    <div class="noor-blob" style="left: -160px; top: 80px; width: 420px; height: 420px; background: radial-gradient(circle at 40% 40%, var(--np-violet), transparent 68%); opacity: 0.6;"></div>
    <div class="noor-blob" style="left: 180px; top: 500px; width: 420px; height: 420px; background: radial-gradient(circle at 40% 40%, var(--np-emerald), transparent 68%); opacity: 0.4;"></div>
@endsection

@section('content')
<div x-data="coursesPage()" x-init="load()" style="display: flex; flex-direction: column; gap: 18px;">

    <div style="display: flex; align-items: center; gap: 12px;">
        <a href="{{ route('home') }}" aria-label="{{ __('Back to home') }}" class="noor-glass" style="width: 44px; height: 44px; border-radius: 16px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 5l-7 7 7 7"></path></svg>
        </a>
        <h1 class="noor-display" style="margin: 0; font-size: 24px;">{{ __('Your courses') }}</h1>
    </div>

    <template x-if="loading">
        <div style="display: flex; flex-direction: column; gap: 14px;">
            <div style="height: 120px; border-radius: 24px; background: rgba(255,255,255,0.06);" class="animate-pulse"></div>
            <div style="height: 120px; border-radius: 24px; background: rgba(255,255,255,0.06);" class="animate-pulse"></div>
            <div style="height: 120px; border-radius: 24px; background: rgba(255,255,255,0.06);" class="animate-pulse"></div>
        </div>
    </template>

    <div x-cloak x-show="!loading" class="noor-vstack">
        <template x-for="path in paths" :key="path.id">
            <a :href="noorUrl('/paths/' + path.id)" class="noor-glass" style="border-radius: 24px; overflow: hidden; display: flex; align-items: center; gap: 14px; padding: 12px;">
                <template x-if="path.cover_image_url">
                    <img loading="lazy" decoding="async" :src="path.cover_image_url" style="width: 72px; height: 72px; object-fit: cover; border-radius: 18px; flex-shrink: 0;">
                </template>
                <template x-if="!path.cover_image_url">
                    <div style="width: 72px; height: 72px; border-radius: 18px; background: linear-gradient(135deg, #10B981, #7C3AED); flex-shrink: 0;"></div>
                </template>
                <div style="display: flex; flex-direction: column; gap: 8px; flex-grow: 1; min-width: 0;">
                    <div style="font-weight: 800; font-size: 16px;" x-text="path.title"></div>
                    <div class="noor-progress-track" style="height: 6px;"><div class="noor-progress-fill" :style="'width:' + progressPercent(path) + '%'"></div></div>
                    <div style="font-size: 12px; color: var(--np-text-muted);" x-text="t(':done / :total lessons', { done: completedCount(path), total: lessonCount(path) })"></div>
                </div>
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,0.6)" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex-shrink: 0;"><path d="M9 5l7 7-7 7"></path></svg>
            </a>
        </template>
    </div>
</div>
@endsection

@section('scripts')
<script>
    function coursesPage() {
        return {
            paths: [],
            loading: true,
            async load() {
                try {
                    const res = await apiFetch('/api/v1/paths');
                    this.paths = res.data;
                } finally {
                    this.loading = false;
                }
            },
            lessonCount(path) {
                return path.levels.reduce((sum, level) => sum + level.lessons.length, 0);
            },
            completedCount(path) {
                return path.levels.reduce((sum, level) => sum + level.lessons.filter(l => l.completed).length, 0);
            },
            progressPercent(path) {
                const total = this.lessonCount(path);
                return total > 0 ? Math.round((this.completedCount(path) / total) * 100) : 0;
            },
        };
    }
</script>
@endsection
