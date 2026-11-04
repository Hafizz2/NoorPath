{{-- Phone, city and time in Islam: asked on sign-up and after a first Google sign-in. --}}
<div style="display: flex; flex-direction: column; gap: 8px;">
    <label for="pf-phone" style="font-size: 13px; font-weight: 700; color: var(--np-text-muted);">{{ __('Phone number') }}</label>
    <div class="noor-input-row">
        <x-app-icon name="smartphone" :size="18" style="color: var(--np-text-muted)" />
        <input id="pf-phone" name="phone" type="tel" placeholder="+251 9XX XXX XXX" autocomplete="tel" required value="{{ old('phone', $user->phone ?? '') }}">
    </div>
</div>
<div style="display: flex; flex-direction: column; gap: 8px;">
    <span style="font-size: 13px; font-weight: 700; color: var(--np-text-muted);">{{ __('City you live in') }}</span>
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
{{-- The real day they became Muslim; Amharic speakers also see it in the Ethiopian calendar. --}}
<div style="display: flex; flex-direction: column; gap: 8px;"
     x-data="{ day: {{ Js::from(old('shahada_date', isset($user) && $user->muslim_since ? $user->muslim_since->toDateString() : '')) }} }">
    <label for="pf-shahada" style="font-size: 13px; font-weight: 700; color: var(--np-text-muted);">{{ __('When did you take your shahada?') }}</label>
    <div class="noor-input-row">
        <x-app-icon name="calendar" :size="18" style="color: var(--np-text-muted)" />
        <input id="pf-shahada" name="shahada_date" type="date" x-model="day" max="{{ today()->toDateString() }}" min="1900-01-01" required>
    </div>
    <span x-show="day && NOOR_LOCALE === 'am'" x-cloak style="font-size: 13px; font-weight: 700; color: var(--np-primary-text);"
          x-text="day ? new Date(day + 'T12:00:00').toLocaleDateString('am-ET-u-ca-ethiopic', { day: 'numeric', month: 'long', year: 'numeric' }).replace(/\s*ዓ\.ም\.?$/, '') + ' ዓ.ም' : ''"></span>
    <span style="font-size: 13px; color: var(--np-text-muted);">{{ __('Not sure of the exact day? Pick the closest date you remember — you can change it later on your profile.') }}</span>
</div>
