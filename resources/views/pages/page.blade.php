@extends('layouts.noor-immersive')

@php
    $title = $page?->getTranslation('title', app()->getLocale()) ?: $fallbackTitle;
    $blocks = $page ? \App\Support\ArticleContent::forApi($page->getTranslation('content', app()->getLocale())) : [];
    $back = url()->previous() !== url()->current() ? url()->previous() : route('home');
@endphp

@section('title', $title.' · Noor Path')

@section('blobs')
    <div class="noor-blob" style="left: 170px; top: -120px; width: 380px; height: 380px; background: radial-gradient(circle at 40% 40%, var(--np-emerald), transparent 68%); opacity: 0.5;"></div>
    <div class="noor-blob" style="left: -170px; top: 380px; width: 400px; height: 400px; background: radial-gradient(circle at 40% 40%, var(--np-violet), transparent 68%); opacity: 0.65;"></div>
@endsection

@section('content')
<div x-data="{ blocks: {!! \App\Support\Languages::alpineJson($blocks) !!} }" style="padding: 16px 22px 48px; display: flex; flex-direction: column; gap: 22px;">
    <header class="noor-glass" style="position: sticky; top: 16px; height: 56px; box-sizing: border-box; padding: 0 6px; border-radius: 20px; display: flex; align-items: center; gap: 8px; z-index: 30;">
        <a href="{{ $back }}" aria-label="{{ __('Back') }}" style="width: 44px; height: 44px; border-radius: 15px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 5l-7 7 7 7"></path></svg>
        </a>
        <span style="flex-grow: 1; font-weight: 800; font-size: 15px;">{{ $title }}</span>
    </header>

    <div style="display: flex; flex-direction: column; align-items: center; gap: 12px; text-align: center; padding-top: 12px;">
        <div class="noor-glass" style="width: 72px; height: 72px; border-radius: 22px; display: flex; align-items: center; justify-content: center;">
            <svg width="42" height="42" viewBox="0 0 40 40" aria-hidden="true"><rect x="8" y="8" width="24" height="24" rx="3" fill="#FFC857"></rect><rect x="8" y="8" width="24" height="24" rx="3" fill="#FFC857" transform="rotate(45 20 20)"></rect><circle cx="20" cy="20" r="7" fill="#0D0A1F"></circle><circle cx="20" cy="20" r="3" fill="#34D399"></circle></svg>
        </div>
        <h1 class="noor-display" style="margin: 0; font-size: 32px;">{{ $title }}</h1>
    </div>

    @if ($blocks)
        <article style="display: flex; flex-direction: column; gap: 22px;">
            @include('partials.noor-article-blocks', ['blocks' => 'blocks', 'cover' => 'null'])
        </article>
    @else
        <p class="noor-glass" style="margin: 0; border-radius: 20px; padding: 18px; text-align: center; color: var(--np-text-muted);">{{ __('Coming soon') }}</p>
    @endif
</div>
@endsection
