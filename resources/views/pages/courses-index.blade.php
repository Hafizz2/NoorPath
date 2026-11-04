@extends('layouts.noor-app')

@section('title', __('Courses').' · Rihla')

@php $navActive = 'journey'; @endphp

@section('content')
<div x-data="coursesPage()" x-init="load()" style="display: flex; flex-direction: column; gap: 18px;">

    @include('partials.noor-hero-header', ['back' => route('home'), 'backLabel' => __('Back to home'), 'title' => __('Your courses')])

    <template x-if="loading">
        <div style="display: flex; flex-direction: column; gap: 14px;">
            <div style="height: 120px; border-radius: 16px; background: var(--np-surface-2);" class="animate-pulse"></div>
            <div style="height: 120px; border-radius: 16px; background: var(--np-surface-2);" class="animate-pulse"></div>
            <div style="height: 120px; border-radius: 16px; background: var(--np-surface-2);" class="animate-pulse"></div>
        </div>
    </template>

    <div x-cloak x-show="!loading" class="noor-vstack">
        <template x-for="path in paths" :key="path.id">
            <a :href="noorUrl('/paths/' + path.id)" class="noor-card" style="border-radius: 16px; overflow: hidden; display: flex; align-items: center; gap: 14px; padding: 12px;">
                <template x-if="path.cover_image_url">
                    <img loading="lazy" decoding="async" :src="path.cover_image_url" style="width: 72px; height: 72px; object-fit: cover; border-radius: 16px; flex-shrink: 0;">
                </template>
                <template x-if="!path.cover_image_url">
                    <div style="width: 72px; height: 72px; border-radius: 16px; background: var(--np-placeholder); flex-shrink: 0;"></div>
                </template>
                <div style="display: flex; flex-direction: column; gap: 8px; flex-grow: 1; min-width: 0;">
                    <div style="font-weight: 800; font-size: 16px;" x-text="path.title"></div>
                    <div class="noor-progress-track" style="height: 6px;"><div class="noor-progress-fill" :style="'width:' + progressPercent(path) + '%'"></div></div>
                    <div style="font-size: 12px; color: var(--np-text-muted);" x-text="t(':done / :total lessons', { done: completedCount(path), total: lessonCount(path) })"></div>
                </div>
                <x-app-icon name="chevron-right" :size="20" style="flex-shrink: 0; color: var(--np-text-muted)" />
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
