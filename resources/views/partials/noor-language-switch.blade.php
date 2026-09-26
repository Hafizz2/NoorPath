{{-- Compact language picker for guests (login / sign-up). --}}
<form method="POST" action="{{ route('locale.update') }}" class="noor-glass" style="margin: 0; display: inline-flex; gap: 4px; padding: 4px; border-radius: 999px;" aria-label="{{ __('Language') }}">
    @csrf
    @foreach (\App\Support\Languages::all() as $code => $name)
        <button type="submit" name="locale" value="{{ $code }}" aria-pressed="{{ $code === app()->getLocale() ? 'true' : 'false' }}"
                style="height: 32px; padding: 0 12px; border-radius: 999px; border: none; font-family: inherit; font-size: 13px; font-weight: 700; cursor: pointer; {{ $code === app()->getLocale() ? 'background: var(--np-gold); color: #1A1033;' : 'background: transparent; color: rgba(255,255,255,0.8);' }}">{{ $name }}</button>
    @endforeach
</form>
