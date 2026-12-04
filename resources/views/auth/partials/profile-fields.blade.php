{{-- Phone, city and time in Islam: asked on sign-up and after a first Google sign-in. --}}
@php
    // Cities from the list, plus the person's own (maybe not yet reviewed) city, plus "Other".
    $cities = \App\Models\City::options();
    $currentCity = old('city_id', $user->city_id ?? null);
    // Their own saved city stays choosable even while it waits for review — never one from form input.
    $savedCity = $user->city_id ?? null;
    if ($savedCity && ! isset($cities[$savedCity]) && ($own = \App\Models\City::find($savedCity))) {
        $cities[$own->id] = $own->name;
    }
    $cityOther = old('city_other');
    $cityOptions = $cities + ['other' => __('Other — my city is not listed')];

    $shahada = old('shahada_date', isset($user) && $user->muslim_since ? $user->muslim_since->toDateString() : '');
    $bornMuslim = (bool) old('born_muslim', isset($user) ? $user->born_muslim : false);
    $months = collect(range(1, 12))->mapWithKeys(fn ($m) => [$m => \Illuminate\Support\Carbon::create(2000, $m, 1)->locale(app()->getLocale())->translatedFormat('F')]);
    $years = collect(range((int) date('Y'), 1950))->mapWithKeys(fn ($y) => [$y => (string) $y]);
@endphp

<div style="display: flex; flex-direction: column; gap: 8px;">
    <label for="pf-phone" style="font-size: 13px; font-weight: 700; color: var(--np-text-muted);">{{ __('Phone number') }}</label>
    <div class="noor-input-row">
        <x-app-icon name="smartphone" :size="18" style="color: var(--np-text-muted)" />
        <input id="pf-phone" name="phone" type="tel" placeholder="+251 9XX XXX XXX" autocomplete="tel" required value="{{ old('phone', $user->phone ?? '') }}">
    </div>
</div>

<div style="display: flex; flex-direction: column; gap: 8px;"
     x-data="{ city: {{ Js::from($cityOther ? 'other' : (string) ($currentCity ?? '')) }}, other: {{ Js::from($cityOther ?? '') }} }">
    <span style="font-size: 13px; font-weight: 700; color: var(--np-text-muted);">{{ __('City you live in') }}</span>
    @include('partials.noor-picker', [
        'title' => __('City you live in'),
        'options' => $cityOptions,
        'value' => $cityOther ? 'other' : $currentCity,
        'model' => 'city',
        'placeholder' => __('Choose your city'),
        'searchable' => true,
        'icon' => 'pin',
    ])
    <input type="hidden" name="city_id" :value="city === 'other' ? '' : city">
    {{-- "Other": they type their city; the team reviews new cities in the admin. --}}
    <div x-show="city === 'other'" x-cloak class="noor-input-row">
        <x-app-icon name="pencil" :size="18" style="color: var(--np-text-muted)" />
        <input name="city_other" x-model="other" :disabled="city !== 'other'" :required="city === 'other'" maxlength="60" autocomplete="address-level2"
               placeholder="{{ __('Type the name of your city or town') }}" aria-label="{{ __('Type the name of your city or town') }}">
    </div>
</div>

{{--
    When they took their shahada: a quick answer (most people don't remember
    the exact day), or the month and year. Amharic speakers also see the date
    in the Ethiopian calendar.
--}}
<div style="display: flex; flex-direction: column; gap: 10px;"
     x-data="noorShahada({{ Js::from($shahada) }}, {{ Js::from($bornMuslim) }})">
    <span style="font-size: 13px; font-weight: 700; color: var(--np-text-muted);">{{ __('When did you take your shahada?') }}</span>
    <div role="radiogroup" aria-label="{{ __('When did you take your shahada?') }}" style="display: flex; flex-wrap: wrap; gap: 8px;">
        @foreach ([
            ['recent', __('In the last month')],
            ['months', __('1–6 months ago')],
            ['year', __('6–12 months ago')],
            ['years', __('1–3 years ago')],
            ['exact', __('I know the month and year')],
            ['birth', __('Muslim since birth')],
        ] as [$key, $label])
            <button type="button" role="radio" class="noor-chip-btn" :aria-checked="mode === '{{ $key }}'" @click="choose('{{ $key }}')"
                    :style="mode === '{{ $key }}' ? 'border-color: var(--np-primary); background: var(--np-primary-soft); color: var(--np-primary-text);' : ''">{{ $label }}</button>
        @endforeach
    </div>
    <div x-show="mode === 'exact'" x-cloak style="display: flex; gap: 10px;">
        <div style="flex: 1.3;">
            @include('partials.noor-picker', ['title' => __('Month'), 'options' => $months->all(), 'value' => '', 'model' => 'month', 'placeholder' => __('Month'), 'compact' => false])
        </div>
        <div style="flex: 1;">
            @include('partials.noor-picker', ['title' => __('Year'), 'options' => $years->all(), 'value' => '', 'model' => 'year', 'placeholder' => __('Year'), 'compact' => false])
        </div>
    </div>
    <input type="hidden" name="shahada_date" :value="date">
    <input type="hidden" name="born_muslim" :value="mode === 'birth' ? 1 : 0">
    <span x-show="date && NOOR_LOCALE === 'am'" x-cloak style="font-size: 13px; font-weight: 700; color: var(--np-primary-text);"
          x-text="date ? '≈ ' + new Date(date + 'T12:00:00').toLocaleDateString('am-ET-u-ca-ethiopic', { month: 'long', year: 'numeric' }).replace(/\s*ዓ\.ም\.?$/, '') + ' ዓ.ም' : ''"></span>
    <span style="font-size: 13px; color: var(--np-text-muted);">{{ __('An approximate answer is fine — you can change it later on your profile.') }}</span>
</div>

<script>
    /** The shahada chooser: a quick answer becomes an approximate date; or month + year. */
    function noorShahada(initial, bornMuslim) {
        const iso = (d) => d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
        const ago = (months, days = 0) => { const d = new Date(); d.setMonth(d.getMonth() - months); d.setDate(d.getDate() - days); return iso(d); };
        const start = initial ? new Date(initial + 'T12:00:00') : null;
        return {
            mode: bornMuslim ? 'birth' : initial ? 'exact' : null,
            month: start ? String(start.getMonth() + 1) : '',
            year: start ? String(start.getFullYear()) : '',
            exactDay: initial || null,
            choose(mode) { this.mode = mode; this.exactDay = null; },
            get date() {
                switch (this.mode) {
                    case 'recent': return ago(0, 14);
                    case 'months': return ago(3);
                    case 'year': return ago(9);
                    case 'years': return ago(24);
                    case 'exact': {
                        if (!this.month || !this.year) return '';
                        // Their saved day, if month and year still match it; otherwise the middle of the month (never in the future).
                        if (this.exactDay && this.exactDay.startsWith(this.year + '-' + this.month.padStart(2, '0'))) return this.exactDay;
                        const d = new Date(Number(this.year), Number(this.month) - 1, 15);
                        return iso(d > new Date() ? new Date() : d);
                    }
                    default: return '';
                }
            },
        };
    }
</script>
