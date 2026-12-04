{{--
    "Get the Rihla app": a slim bar at the top of the page for visitors on an
    Android browser (e.g. someone who opened a shared story). Not on iPhone or
    computers, not inside the installed web app, and gone for 30 days after ×.
    It is a bar, not a pop-up, so the shared story is readable straight away.
    Shown only when there is something to download (ANDROID_PLAY_URL or
    ANDROID_APK_URL). Phones that have the app open these links in it directly.
--}}
@if (config('services.android.play_url') || config('services.android.apk_url'))
<div x-data="noorGetApp()" x-show="show" x-cloak class="noor-get-app" role="region" :aria-label="t('Get the Rihla app')">
    <button type="button" class="noor-get-app-close" @click="dismiss()" :aria-label="t('Close')">&times;</button>
    @include('partials.rihla-logo', ['size' => 36, 'mark' => true])
    <div style="flex: 1; min-width: 0;">
        <strong style="display: block; font-size: 14px; line-height: 1.3;">{{ __('Rihla for Android') }}</strong>
        <span style="display: block; font-size: 12.5px; line-height: 1.35; color: var(--np-text-muted);">{{ __('Works offline, with daily reminders.') }}</span>
    </div>
    <a href="{{ route('download.android') }}" class="noor-get-app-btn" @click="dismiss()">{{ __('Get the app') }}</a>
</div>
<style>
    .noor-get-app { display: flex; align-items: center; gap: 10px; padding: 10px 14px 10px 6px; padding-top: calc(10px + env(safe-area-inset-top)); background: var(--np-surface); border-bottom: 1px solid var(--np-border); color: var(--np-text); }
    .noor-get-app-close { flex: none; width: 30px; height: 30px; border: 0; background: none; color: var(--np-text-faint); font-size: 22px; line-height: 1; cursor: pointer; }
    .noor-get-app-btn { flex: none; padding: 8px 14px; border-radius: 999px; background: var(--np-primary); color: var(--np-on-primary); font-weight: 700; font-size: 13.5px; text-decoration: none; }
</style>
<script>
    function noorGetApp() {
        const KEY = 'rihla-get-app-dismissed';
        return {
            show: false,
            init() {
                const android = /Android/i.test(navigator.userAgent);
                const installed = window.matchMedia('(display-mode: standalone)').matches || document.referrer.startsWith('android-app://');
                let dismissed = 0;
                try { dismissed = Number(localStorage.getItem(KEY)) || 0; } catch (e) {}
                this.show = android && !installed && Date.now() - dismissed > 30 * 24 * 3600 * 1000;
            },
            dismiss() {
                this.show = false;
                try { localStorage.setItem(KEY, String(Date.now())); } catch (e) {}
            },
        };
    }
</script>
@endif
