{{-- <x-app-icon name="flame" :size="20" /> — see App\Support\Icons. Color comes from the parent's `color`. --}}
@props(['name', 'size' => 20])
@php $icon = \App\Support\Icons::get($name); @endphp
<svg {{ $attributes->merge(['width' => $size, 'height' => $size]) }} viewBox="0 0 24 24" fill="{{ $icon['filled'] ? 'currentColor' : 'none' }}" stroke="{{ $icon['filled'] ? 'none' : 'currentColor' }}" stroke-width="{{ $size <= 16 ? 2.2 : 1.9 }}" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icon['body'] !!}</svg>
