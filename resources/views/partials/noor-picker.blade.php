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
            <x-app-icon name="map-pin" :size="18" style="flex-shrink: 0; color: var(--np-text-muted)" />
        @elseif (($icon ?? null) === 'globe')
            <x-app-icon name="globe" :size="18" style="flex-shrink: 0; color: var(--np-text-muted)" />
        @endif
        <span class="noor-picker-value" :class="{ placeholder: !selectedLabel }" x-text="selectedLabel || {{ \Illuminate\Support\Js::from($placeholder ?? '') }}"></span>
        <x-app-icon name="chevron-down" :size="16" style="flex-shrink: 0; color: var(--np-text-muted)" />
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
                        <x-app-icon name="x" :size="18" />
                    </button>
                </div>
                @if ($searchable ?? false)
                    <div class="noor-input-row" style="flex-shrink: 0;">
                        <x-app-icon name="search" :size="18" style="color: var(--np-text-muted)" />
                        <input type="search" x-model="query" placeholder="{{ __('Search…') }}" aria-label="{{ __('Search…') }}">
                    </div>
                @endif
                <div class="noor-sheet-list" role="listbox" aria-label="{{ $title }}">
                    <template x-for="option in filtered" :key="option.value">
                        <button type="button" role="option" :aria-selected="option.value === value" @click="choose(option)" class="noor-sheet-option" :class="{ selected: option.value === value }">
                            <span x-text="option.label"></span>
                            <x-app-icon name="check" :size="20" x-show="option.value === value" style="color: var(--np-primary-text)" />
                        </button>
                    </template>
                    <p x-show="filtered.length === 0" style="margin: 0; padding: 18px 4px; text-align: center; color: var(--np-text-muted); font-size: 14px;">{{ __('Nothing found.') }}</p>
                </div>
            </div>
        </div>
    </template>
</div>
