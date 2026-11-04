{{-- Compact language picker for guests (login / sign-up). Inside the navy panel it is see-through. --}}
<form method="POST" action="{{ route('locale.update') }}" class="noor-lang-switch" style="margin: 0; display: inline-flex; gap: 2px; padding: 4px; border-radius: 999px;" aria-label="{{ __('Language') }}">
    @csrf
    @foreach (\App\Support\Languages::all() as $code => $name)
        <button type="submit" name="locale" value="{{ $code }}" aria-pressed="{{ $code === app()->getLocale() ? 'true' : 'false' }}"
                style="height: 32px; padding: 0 12px; border-radius: 999px; border: none; font-family: inherit; font-size: 13px; font-weight: 700; cursor: pointer; " @class(['active' => $code === app()->getLocale()])>{{ $name }}</button>
    @endforeach
</form>
