{{--
    Bottom-sheet picker used instead of native <select>s (city, language, filters).

    @include('partials.noor-picker', [
        'title'       => __('City'),                 // sheet heading + accessible label
        'options'     => [id => label, …],           // server-side options, or…
        'optionsExpr' => "() => cities.map(…)",      // …a JS expression returning [{value, label}]
        'name'        => 'city_id',                  // hidden input for forms (optional)
        'value'       => old('city_id'),
        'model'       => 'city',                     // bind to a parent Alpine variable (optional)
        'placeholder' => __('Choose your city'),
        'searchable'  => true,
        'submit'      => false,                      // submit the parent form on choose
        'icon'        => 'pin' | 'globe' | null,
        'compact'     => false,                      // smaller trigger (e.g. inside a settings row)
    ])
--}}
@php
    $optionsJs = $optionsExpr ?? \App\Support\Languages::alpineJson(collect($options ?? [])->map(fn ($label, $value) => ['value' => (string) $value, 'label' => $label])->values());
    $compact = $compact ?? false;
@endphp
<div x-data="noorPicker({ options: {!! $optionsJs !!}, value: {{ \Illuminate\Support\Js::from((string) ($value ?? '')) }}, submit: {{ ($submit ?? false) ? 'true' : 'false' }} })"
     @if (! empty($model)) x-modelable="value" x-model="{{ $model }}" @endif
     style="{{ $compact ? 'flex-shrink: 0;' : 'width: 100%;' }}">
    @if (! empty($name))
        <input type="hidden" name="{{ $name }}" :value="value">
    @endif

    <button type="button" @click="show()" class="noor-picker-trigger {{ $compact ? 'compact' : '' }}" aria-haspopup="dialog" :aria-expanded="open" aria-label="{{ $title }}">
        @if (($icon ?? null) === 'pin')
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,0.7)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex-shrink: 0;"><path d="M12 21s-7-6.1-7-11.5a7 7 0 0 1 14 0C19 14.9 12 21 12 21z"></path><circle cx="12" cy="9.5" r="2.5"></circle></svg>
        @elseif (($icon ?? null) === 'globe')
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,0.7)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex-shrink: 0;"><circle cx="12" cy="12" r="9"></circle><path d="M3 12h18"></path><path d="M12 3a14 14 0 0 1 0 18a14 14 0 0 1 0-18z"></path></svg>
        @endif
        <span class="noor-picker-value" :class="{ placeholder: !selectedLabel }" x-text="selectedLabel || {{ \Illuminate\Support\Js::from($placeholder ?? '') }}"></span>
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,0.75)" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex-shrink: 0;"><path d="m6 9 6 6 6-6"></path></svg>
    </button>

    <template x-teleport="body">
        <div x-show="open" x-cloak class="noor noor-sheet-layer" @keydown.escape.window="open && close()">
            <div class="noor-sheet-backdrop" @click="close()" x-show="open" x-transition.opacity></div>
            <div class="noor-sheet" role="dialog" aria-modal="true" aria-label="{{ $title }}"
                 x-show="open" x-transition:enter="noor-sheet-enter" x-transition:enter-start="noor-sheet-from" x-transition:leave="noor-sheet-enter" x-transition:leave-end="noor-sheet-from">
                <div class="noor-sheet-handle" aria-hidden="true"></div>
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 12px;">
                    <h2 class="noor-display" style="margin: 0; font-size: 20px;">{{ $title }}</h2>
                    <button type="button" @click="close()" aria-label="{{ __('Close') }}" class="noor-sheet-close">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 6l12 12"></path><path d="M18 6 6 18"></path></svg>
                    </button>
                </div>
                @if ($searchable ?? false)
                    <div class="noor-input-row" style="flex-shrink: 0;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,0.7)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><path d="m20 20-3.5-3.5"></path></svg>
                        <input type="search" x-model="query" placeholder="{{ __('Search…') }}" aria-label="{{ __('Search…') }}">
                    </div>
                @endif
                <div class="noor-sheet-list" role="listbox" aria-label="{{ $title }}">
                    <template x-for="option in filtered" :key="option.value">
                        <button type="button" role="option" :aria-selected="option.value === value" @click="choose(option)" class="noor-sheet-option" :class="{ selected: option.value === value }">
                            <span x-text="option.label"></span>
                            <svg x-show="option.value === value" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#FFC857" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5L20 7"></path></svg>
                        </button>
                    </template>
                    <p x-show="filtered.length === 0" style="margin: 0; padding: 18px 4px; text-align: center; color: var(--np-text-muted); font-size: 14px;">{{ __('Nothing found.') }}</p>
                </div>
            </div>
        </div>
    </template>
</div>
