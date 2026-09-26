@extends('layouts.noor-immersive')

@section('title', __('A few details').' · Noor Path')

@section('blobs')
    <div class="noor-blob" style="left: 170px; top: -140px; width: 400px; height: 400px; background: radial-gradient(circle at 40% 40%, var(--np-violet), transparent 68%); opacity: 0.75;"></div>
    <div class="noor-blob" style="left: -180px; top: 300px; width: 400px; height: 400px; background: radial-gradient(circle at 40% 40%, var(--np-emerald), transparent 68%); opacity: 0.55;"></div>
@endsection

@php $user = auth()->user(); @endphp

@section('content')
<div style="position: relative; box-sizing: border-box; min-height: 100vh; padding: 32px 22px; display: flex; flex-direction: column; gap: 20px;"
     x-data="{ stage: {{ Js::from(old('journey_stage', $user->journey_stage ?? 'new')) }} }">
    <div style="display: flex; flex-direction: column; gap: 6px;">
        <h1 class="noor-display" style="margin: 0; font-size: 32px; line-height: 1.05;">Assalamu alaikum{{ $user->name ? ', '.strtok($user->name, ' ') : '' }}</h1>
        <p style="margin: 0; font-size: 16px; line-height: 1.5; color: var(--np-text-muted);">{{ __('A few details so we can guide you better. This stays private.') }}</p>
    </div>

    @if ($errors->any())
        <div class="noor-glass" style="border-radius: 16px; padding: 12px 14px; font-size: 13px; color: #FFD9E0;">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('profile.complete.store') }}" style="display: flex; flex-direction: column; gap: 20px;">
        @csrf
        <input type="hidden" name="journey_stage" x-bind:value="stage">

        <div class="noor-glass" style="margin: 0; border-radius: 28px; padding: 20px; display: flex; flex-direction: column; gap: 16px;">
            <div style="display: flex; flex-direction: column; gap: 8px;">
                <label for="cp-name" style="font-size: 13px; font-weight: 700; color: rgba(255,255,255,0.8);">{{ __('Full name') }}</label>
                <div class="noor-input-row">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,0.7)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"></circle><path d="M4 21a8 8 0 0 1 16 0"></path></svg>
                    <input id="cp-name" name="name" type="text" placeholder="{{ __('Your full name') }}" autocomplete="name" required value="{{ old('name', $user->name) }}">
                </div>
            </div>
            @include('auth.partials.profile-fields')
        </div>

        @if ($user->muslim_since === null)
            <fieldset style="margin: 0; padding: 0; border: none; display: flex; flex-direction: column; gap: 10px;">
                <legend class="noor-display" style="margin-bottom: 12px; padding: 0; font-size: 19px;">{{ __('Where are you on your journey?') }}</legend>
                @foreach ([
                    ['id' => 'new', 'title' => __('I just took my shahada'), 'sub' => __('Start from the very first steps')],
                    ['id' => 'learning', 'title' => __('I am learning about Islam'), 'sub' => __('Explore at your own pace')],
                    ['id' => 'while', 'title' => __('I have been Muslim a while'), 'sub' => __('Fill in the gaps you missed')],
                ] as $o)
                    <button type="button" @click="stage = '{{ $o['id'] }}'" :aria-pressed="stage === '{{ $o['id'] }}'"
                            :style="'display: flex; align-items: center; gap: 12px; width: 100%; min-height: 60px; padding: 8px 14px; border-radius: 18px; color: #ffffff; text-align: left; cursor: pointer;' + (stage === '{{ $o['id'] }}' ? ' background: rgba(255,200,87,0.12); border: 2px solid #FFC857;' : ' background: rgba(255,255,255,0.07); border: 1px solid rgba(255,255,255,0.2);')">
                        <span :style="'width: 22px; height: 22px; border-radius: 50%; box-sizing: border-box; flex-shrink: 0; border: 2px solid ' + (stage === '{{ $o['id'] }}' ? '#FFC857; box-shadow: inset 0 0 0 4px #1A1033; background: #FFC857;' : 'rgba(255,255,255,0.45);')"></span>
                        <span style="display: flex; flex-direction: column; gap: 2px;"><span style="font-size: 15px; font-weight: 700;">{{ $o['title'] }}</span><span style="font-size: 13px; color: rgba(255,255,255,0.74);">{{ $o['sub'] }}</span></span>
                    </button>
                @endforeach
            </fieldset>
        @endif

        <button type="submit" class="noor-gold-btn"><span>{{ __('Continue') }}</span></button>
    </form>

    <form method="POST" action="{{ route('logout') }}" style="margin: 0; text-align: center;">
        @csrf
        <button type="submit" style="border: none; background: transparent; color: var(--np-text-muted); font-size: 14px; font-weight: 600; cursor: pointer;">{{ __('Not you? Log out') }}</button>
    </form>
</div>
@endsection
