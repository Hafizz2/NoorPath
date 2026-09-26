@extends('layouts.noor-immersive')

@section('title', __('Sign up').' · Noor Path')

@section('blobs')
    <div class="noor-blob" style="left: 170px; top: -140px; width: 400px; height: 400px; background: radial-gradient(circle at 40% 40%, var(--np-violet), transparent 68%); opacity: 0.75;"></div>
    <div class="noor-blob" style="left: -180px; top: 300px; width: 400px; height: 400px; background: radial-gradient(circle at 40% 40%, var(--np-emerald), transparent 68%); opacity: 0.55;"></div>
    <div class="noor-blob" style="left: 170px; top: 640px; width: 360px; height: 360px; background: radial-gradient(circle at 40% 40%, var(--np-cyan), transparent 68%); opacity: 0.45;"></div>
@endsection

@section('content')
<div style="position: relative; box-sizing: border-box; min-height: 100vh; padding: 20px 22px 32px; display: flex; flex-direction: column; gap: 20px;"
     x-data="{ show: false, stage: 'new', agreed: false }">
    <div style="display: flex; align-items: center; gap: 12px;">
        <a href="{{ route('login') }}" aria-label="{{ __('Back to log in') }}" class="noor-glass" style="width: 44px; height: 44px; border-radius: 16px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 5l-7 7 7 7"></path></svg>
        </a>
        <div style="flex-grow: 1; display: flex; justify-content: center;">@include('partials.noor-language-switch')</div>
        <div class="noor-glass" style="width: 44px; height: 44px; border-radius: 14px; display: flex; align-items: center; justify-content: center;">
            <svg width="26" height="26" viewBox="0 0 40 40" aria-hidden="true"><rect x="8" y="8" width="24" height="24" rx="3" fill="#FFC857"></rect><rect x="8" y="8" width="24" height="24" rx="3" fill="#FFC857" transform="rotate(45 20 20)"></rect><circle cx="20" cy="20" r="7" fill="#0D0A1F"></circle><circle cx="20" cy="20" r="3" fill="#34D399"></circle></svg>
        </div>
    </div>

    <div style="display: flex; flex-direction: column; gap: 6px;">
        <h1 class="noor-display" style="margin: 0; font-size: 34px; line-height: 1.05;">{{ __('Begin your journey') }}</h1>
        <p style="margin: 0; font-size: 16px; line-height: 1.5; color: var(--np-text-muted);">{{ __('Create your free account. We\'ll walk with you, one step at a time.') }}</p>
    </div>

    @if ($errors->any())
        <div class="noor-glass" style="border-radius: 16px; padding: 12px 14px; font-size: 13px; color: #FFD9E0;">{{ $errors->first() }}</div>
    @endif

    @if (config('services.google.enabled'))
    @include('auth.partials.google-button', ['label' => __('Sign up with Google')])

    <div style="display: flex; align-items: center; gap: 12px; font-size: 13px; font-weight: 600; color: var(--np-text-muted);">
        <div style="flex-grow: 1; height: 1px; background: rgba(255,255,255,0.18);"></div><span>{{ __('or sign up with email') }}</span><div style="flex-grow: 1; height: 1px; background: rgba(255,255,255,0.18);"></div>
    </div>
    @endif

    <form method="POST" action="{{ route('register') }}" style="display: flex; flex-direction: column; gap: 20px;">
        @csrf
        <input type="hidden" name="journey_stage" x-bind:value="stage">

        <div class="noor-glass" style="margin: 0; border-radius: 28px; padding: 20px; display: flex; flex-direction: column; gap: 16px;">
            <div style="display: flex; flex-direction: column; gap: 8px;">
                <label for="su-name" style="font-size: 13px; font-weight: 700; color: rgba(255,255,255,0.8);">{{ __('Full name') }}</label>
                <div class="noor-input-row">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,0.7)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"></circle><path d="M4 21a8 8 0 0 1 16 0"></path></svg>
                    <input id="su-name" name="name" type="text" placeholder="{{ __('Your full name') }}" autocomplete="name" required value="{{ old('name') }}">
                </div>
            </div>
            <div style="display: flex; flex-direction: column; gap: 8px;">
                <label for="su-email" style="font-size: 13px; font-weight: 700; color: rgba(255,255,255,0.8);">{{ __('Email') }}</label>
                <div class="noor-input-row">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,0.7)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="3"></rect><path d="m4 7 8 6 8-6"></path></svg>
                    <input id="su-email" name="email" type="email" placeholder="you@example.com" autocomplete="email" required value="{{ old('email') }}">
                </div>
            </div>
            @include('auth.partials.profile-fields')
            <div style="display: flex; flex-direction: column; gap: 8px;">
                <label for="su-pw" style="font-size: 13px; font-weight: 700; color: rgba(255,255,255,0.8);">{{ __('Password') }}</label>
                <div class="noor-input-row">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,0.7)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"></rect><path d="M8 11V7a4 4 0 0 1 8 0v4"></path></svg>
                    <input id="su-pw" name="password" :type="show ? 'text' : 'password'" placeholder="{{ __('At least 8 characters') }}" autocomplete="new-password" minlength="8" required>
                    <button type="button" @click="show = !show" aria-label="{{ __('Show or hide password') }}" style="width: 40px; height: 40px; margin-right: -8px; border: none; background: transparent; color: rgba(255,255,255,0.75); display: flex; align-items: center; justify-content: center; cursor: pointer; padding: 0;">
                        <svg x-show="!show" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                        <svg x-show="show" x-cloak width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3l18 18"></path><path d="M10.6 5.1A10.8 10.8 0 0 1 12 5c6.5 0 10 7 10 7a17 17 0 0 1-3 3.9"></path><path d="M6.6 6.6A17 17 0 0 0 2 12s3.5 7 10 7a10 10 0 0 0 5.4-1.6"></path><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"></path></svg>
                    </button>
                </div>
            </div>
        </div>

        <fieldset style="margin: 0; padding: 0; border: none; display: flex; flex-direction: column; gap: 10px;">
            <legend class="noor-display" style="margin-bottom: 12px; padding: 0; font-size: 19px;">{{ __('Where are you on your journey?') }}</legend>

            @foreach ([
                ['id' => 'new', 'title' => __('I just took my shahada'), 'sub' => __('Start from the very first steps')],
                ['id' => 'learning', 'title' => __('I am learning about Islam'), 'sub' => __('Explore at your own pace')],
                ['id' => 'while', 'title' => __('I have been Muslim a while'), 'sub' => __('Fill in the gaps you missed')],
            ] as $o)
                <button type="button" @click="stage = '{{ $o['id'] }}'" :aria-pressed="stage === '{{ $o['id'] }}'"
                        style="position: relative; display: flex; align-items: center; gap: 12px; width: 100%; min-height: 60px; padding: 8px 14px; border-radius: 18px; background: rgba(255,255,255,0.07); border: 1px solid rgba(255,255,255,0.2); color: #ffffff; text-align: left; cursor: pointer;">
                    <span x-show="stage === '{{ $o['id'] }}'" x-cloak style="position: absolute; left: -1px; top: -1px; right: -1px; bottom: -1px; border-radius: 18px; border: 2px solid #FFC857; background: rgba(255,200,87,0.12);"></span>
                    <span x-show="stage === '{{ $o['id'] }}'" x-cloak class="noor-center" style="position: relative; width: 22px; height: 22px; border-radius: 50%; border: 2px solid #FFC857; box-sizing: border-box; flex-shrink: 0;"><span style="width: 10px; height: 10px; border-radius: 50%; background: #FFC857;"></span></span>
                    <span x-show="stage !== '{{ $o['id'] }}'" style="width: 22px; height: 22px; border-radius: 50%; border: 2px solid rgba(255,255,255,0.45); box-sizing: border-box; flex-shrink: 0;"></span>
                    <span style="position: relative; display: flex; flex-direction: column; gap: 2px;"><span style="font-size: 15px; font-weight: 700;">{{ $o['title'] }}</span><span style="font-size: 13px; color: rgba(255,255,255,0.74);">{{ $o['sub'] }}</span></span>
                </button>
            @endforeach
        </fieldset>

        <div style="display: flex; align-items: flex-start; gap: 12px; color: rgba(255,255,255,0.85); font-size: 14px; line-height: 1.45;">
            <button type="button" @click="agreed = !agreed" role="checkbox" :aria-checked="agreed" aria-labelledby="su-terms-text" style="border: none; background: transparent; padding: 0; cursor: pointer; flex-shrink: 0; display: flex;">
            <span x-show="agreed" x-cloak class="noor-center" style="width: 24px; height: 24px; border-radius: 8px; background: #059669; flex-shrink: 0;"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5L20 7"></path></svg></span>
            <span x-show="!agreed" style="width: 24px; height: 24px; border-radius: 8px; border: 2px solid rgba(255,255,255,0.5); box-sizing: border-box; flex-shrink: 0;"></span>
            </button>
            <span id="su-terms-text" @click="agreed = !agreed" style="cursor: pointer;">{!! __('I agree to the :terms. Your journey stays private unless you choose to share it.', ['terms' => '<a href="'.e(route('terms')).'" target="_blank" rel="noopener" @click.stop style="font-weight: 800; color: var(--np-gold-soft); text-decoration: underline; text-underline-offset: 3px;">'.e(__('Terms & Privacy Policy')).'</a>']) !!}</span>
        </div>
        <input type="hidden" name="terms" x-bind:value="agreed ? '1' : '0'">

        <button type="submit" class="noor-gold-btn" style="flex-shrink: 0;" :disabled="!agreed"><span>{{ __('Create my account') }}</span></button>
        <p style="margin: 0; text-align: center; font-size: 15px; color: var(--np-text-muted);">{{ __('Already have an account?') }} <a href="{{ route('login') }}" style="font-weight: 800; color: var(--np-gold-soft);">{{ __('Log in') }}</a></p>
    </form>
</div>
@endsection
