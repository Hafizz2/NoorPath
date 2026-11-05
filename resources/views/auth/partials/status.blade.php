{{-- Messages after an auth action: success (status), mail trouble (mail_error) and the first form error. --}}
@if (session('status'))
    <div class="noor-card" role="status" style="border-radius: 16px; padding: 12px 14px; font-size: 14px; line-height: 1.5; font-weight: 600; color: var(--np-success); display: flex; gap: 10px; align-items: flex-start;">
        <x-app-icon name="check-circle" :size="18" style="flex-shrink: 0; margin-top: 1px;" /><span>{{ session('status') }}</span>
    </div>
@endif
@if (session('mail_error'))
    <div class="noor-card" role="alert" style="border-radius: 16px; padding: 12px 14px; font-size: 14px; line-height: 1.5; color: var(--np-danger);">{{ session('mail_error') }}</div>
@endif
@if ($errors->any())
    <div class="noor-card" role="alert" style="border-radius: 16px; padding: 12px 14px; font-size: 13px; color: var(--np-heart);">{{ $errors->first() }}</div>
@endif
