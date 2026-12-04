{{--
    Pop-up messages from the team (admin → Notifications → Pop-ups): the first
    one this learner hasn't answered shows over the page; "OK" records it, so
    the admin sees how many saw it, and the next one (if any) follows.
--}}
@auth
<div x-data="noorPopups()" x-init="load()" x-cloak>
    <template x-if="current">
        <div class="noor-popup-scrim" role="dialog" aria-modal="true" :aria-label="current.title" @keydown.escape.prevent>
            <div class="noor-popup" x-transition:enter="noor-popup-in">
                <template x-if="current.image_url">
                    <img :src="current.image_url" alt="" class="noor-popup-image">
                </template>
                <template x-if="!current.image_url">
                    <div class="noor-popup-top">@include('partials.rihla-logo', ['size' => 52, 'onHero' => true])</div>
                </template>
                <div class="noor-popup-body">
                    <h2 class="noor-display" x-text="current.title"></h2>
                    <p x-text="current.body"></p>
                </div>
                <div style="padding: 0 20px 20px; display: flex; flex-direction: column; gap: 8px;">
                    <button type="button" class="noor-btn-primary" x-ref="ok" @click="ok()" :disabled="busy" x-text="current.button_label || t('OK')"></button>
                    <span x-show="queue.length > 1" style="text-align: center; font-size: 12px; color: var(--np-text-faint);" x-text="t(':current of :total', { current: 1, total: queue.length })"></span>
                </div>
            </div>
        </div>
    </template>
</div>
<script>
    function noorPopups() {
        return {
            queue: [],
            busy: false,
            get current() { return this.queue[0] || null; },
            async load() {
                try { this.queue = (await apiFetch('/api/v1/popups')).data || []; } catch (e) { this.queue = []; }
                if (this.current) this.$nextTick(() => this.$refs.ok && this.$refs.ok.focus());
            },
            async ok() {
                const popup = this.current;
                this.busy = true;
                try { await apiFetch('/api/v1/popups/' + popup.id + '/ack', { method: 'POST', body: JSON.stringify({ platform: 'web' }) }); } catch (e) {}
                this.busy = false;
                this.queue.shift();
                if (popup.link_url && /^(\/|https?:\/\/)/.test(popup.link_url)) {
                    window.location.href = /^https?:\/\//.test(popup.link_url) ? popup.link_url : noorUrl(popup.link_url.replace(/^\/app/, ''));
                }
            },
        };
    }
</script>
@endauth
