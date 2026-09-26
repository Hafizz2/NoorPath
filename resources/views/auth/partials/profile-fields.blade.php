{{-- Phone, city and time in Islam: asked on sign-up and after a first Google sign-in. --}}
<div style="display: flex; flex-direction: column; gap: 8px;">
    <label for="pf-phone" style="font-size: 13px; font-weight: 700; color: rgba(255,255,255,0.8);">{{ __('Phone number') }}</label>
    <div class="noor-input-row">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,0.7)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="7" y="2.5" width="10" height="19" rx="2.5"></rect><path d="M11 18h2"></path></svg>
        <input id="pf-phone" name="phone" type="tel" placeholder="+251 9XX XXX XXX" autocomplete="tel" required value="{{ old('phone', $user->phone ?? '') }}">
    </div>
</div>
<div style="display: flex; flex-direction: column; gap: 8px;">
    <span style="font-size: 13px; font-weight: 700; color: rgba(255,255,255,0.8);">{{ __('City you live in') }}</span>
    @include('partials.noor-picker', [
        'title' => __('City you live in'),
        'name' => 'city_id',
        'options' => \App\Models\City::options(),
        'value' => old('city_id', $user->city_id ?? null),
        'placeholder' => __('Choose your city'),
        'searchable' => true,
        'icon' => 'pin',
    ])
</div>
<div style="display: flex; flex-direction: column; gap: 8px;" x-data="{ unit: {{ Js::from(old('islam_unit', 'years')) }} }">
    <label for="pf-islam" style="font-size: 13px; font-weight: 700; color: rgba(255,255,255,0.8);">{{ __('How long have you been Muslim?') }}</label>
    <div style="display: flex; gap: 8px;">
        <div class="noor-input-row" style="flex: 1 1 0; min-width: 0;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,0.7)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21a9 9 0 100-18 9 9 0 000 18zM12 7v5l3 2"></path></svg>
            <input id="pf-islam" name="islam_amount" type="number" inputmode="numeric" min="0" max="100" placeholder="{{ __('e.g. 10') }}" required value="{{ old('islam_amount') }}">
        </div>
        <input type="hidden" name="islam_unit" x-bind:value="unit">
        <div class="noor-glass" role="group" aria-label="{{ __('Months or years') }}" style="display: flex; padding: 4px; border-radius: 16px; gap: 4px; flex-shrink: 0;">
            @foreach (['months' => __('Months'), 'years' => __('Years')] as $value => $label)
                <button type="button" @click="unit = '{{ $value }}'" :aria-pressed="unit === '{{ $value }}'"
                        :style="'height: 44px; padding: 0 14px; border-radius: 12px; border: none; font-family: inherit; font-size: 14px; font-weight: 700; cursor: pointer;' + (unit === '{{ $value }}' ? ' background: var(--np-gold); color: #1A1033;' : ' background: transparent; color: rgba(255,255,255,0.8);')">{{ $label }}</button>
            @endforeach
        </div>
    </div>
    <span style="font-size: 12.5px; color: var(--np-text-muted);">{{ __('Just took your shahada? Enter 0 months.') }}</span>
</div>
