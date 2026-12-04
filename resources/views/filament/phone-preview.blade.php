{{--
    Phone preview for the article editor: the app's own lesson page in an
    iframe, floating in the corner so authors keep writing while they watch.
    It's sent the unsaved article every few seconds (HasPhonePreview).
--}}
<div
    x-data="{
        open: false,
        timer: null,
        busy: false,
        init() {
            try { this.open = localStorage.getItem('rihla-phone-preview') !== '0'; } catch (e) { this.open = true; }
            this.timer = setInterval(() => this.refresh(), 4000);
        },
        destroy() { clearInterval(this.timer); },
        toggle() {
            this.open = ! this.open;
            try { localStorage.setItem('rihla-phone-preview', this.open ? '1' : '0'); } catch (e) {}
            if (this.open) this.$nextTick(() => this.refresh());
        },
        async refresh() {
            if (! this.open || this.busy || document.hidden || ! this.$refs.frame?.contentWindow) return;
            this.busy = true;
            try {
                const payload = await $wire.previewPayload();
                this.$refs.frame.contentWindow.postMessage({ type: 'rihla-preview', ...payload }, window.location.origin);
            } finally {
                this.busy = false;
            }
        },
    }"
>
    <x-filament::button color="gray" icon="heroicon-m-device-phone-mobile" x-on:click="toggle()">
        <span x-text="open ? 'Hide phone preview' : 'Show phone preview'"></span>
    </x-filament::button>

    <div x-show="open" x-cloak x-transition.opacity
        style="position: fixed; right: 20px; bottom: 20px; z-index: 30; width: 300px; height: min(640px, calc(100vh - 100px)); display: flex; flex-direction: column; border-radius: 34px; padding: 10px; background: #061b1c; box-shadow: 0 20px 50px rgba(0,0,0,.35);">
        <div style="display: flex; align-items: center; gap: 6px; padding: 2px 8px 8px; color: #cbd5e1; font-size: 12px; font-weight: 600;">
            <span style="flex-grow: 1;">Phone preview · updates as you type</span>
            <button type="button" x-on:click="refresh()" title="Refresh" style="display: flex; padding: 4px; color: inherit;"><x-filament::icon icon="heroicon-m-arrow-path" class="h-4 w-4" /></button>
            <button type="button" x-on:click="toggle()" title="Hide" style="display: flex; padding: 4px; color: inherit;"><x-filament::icon icon="heroicon-m-x-mark" class="h-4 w-4" /></button>
        </div>
        <iframe x-ref="frame" src="{{ route('admin.preview') }}" title="Phone preview" x-on:load="refresh()"
            style="flex-grow: 1; width: 100%; border: 0; border-radius: 26px; background: #fff;"></iframe>
    </div>
</div>
