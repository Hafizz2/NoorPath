@extends('layouts.noor-immersive')

@php
    $title = $page?->getTranslation('title', app()->getLocale()) ?: $fallbackTitle;
    $blocks = $page ? \App\Support\ArticleContent::forApi($page->getTranslation('content', app()->getLocale())) : [];
    $back = url()->previous() !== url()->current() ? url()->previous() : route('home');
@endphp

@section('title', $title.' · Rihla')

@section('content')
<div x-data="{ blocks: {!! \App\Support\Languages::alpineJson($blocks) !!} }" style="padding: 16px 22px 48px; display: flex; flex-direction: column; gap: 22px;">
    <div style="margin: -16px -2px 0;">
        @include('partials.noor-hero-header', ['back' => $back, 'eyebrow' => 'Rihla', 'title' => $title, 'flat' => true, 'floatBack' => true])
    </div>

    @if ($blocks)
        <article style="display: flex; flex-direction: column; gap: 22px;">
            @include('partials.noor-article-blocks', ['blocks' => 'blocks', 'cover' => 'null'])
        </article>
    @else
        <p class="noor-card" style="margin: 0; border-radius: 16px; padding: 18px; text-align: center; color: var(--np-text-muted);">{{ __('Coming soon') }}</p>
    @endif
</div>
@endsection
