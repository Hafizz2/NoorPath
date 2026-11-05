@extends('layouts.noor-immersive')

@section('title', __('Lesson').' · Rihla')

{{--
    The admin's phone preview (inside an iframe beside the lesson editor).
    The editor posts the unsaved article here: { type: 'rihla-preview', title, cover, blocks }.
--}}
@section('content')
<div x-data="{ title: '', cover: null, blocks: [] }"
    @message.window="if ($event.origin === location.origin && $event.data && $event.data.type === 'rihla-preview') { title = $event.data.title; cover = $event.data.cover; blocks = $event.data.blocks }"
    style="padding: 16px 22px 60px; display: flex; flex-direction: column; gap: 22px;">
    <h1 x-show="title && !blocks.some(b => b.type === 'hero')" class="noor-display" style="margin: 0; font-size: 28px; line-height: 1.15;" x-text="title"></h1>
    <template x-if="cover && !blocks.some(b => b.type === 'hero')">
        <img :src="cover" alt="" style="width: 100%; height: 190px; object-fit: cover; border-radius: 16px; display: block;">
    </template>
    <article style="display: flex; flex-direction: column; gap: 22px;">
        @include('partials.noor-article-blocks', ['blocks' => 'blocks', 'cover' => 'cover'])
    </article>
</div>
@endsection
