{{--
    "Ask Rihla": a floating chat button that opens a chat answering from the
    lessons, guides and daily tasks (noorSearchEngine). Works offline. Built so
    an AI answer can later be added above the results without changing the UI.
    Any element can open it: $dispatch('rihla:open-chat').
    Switched off in the admin (Settings → Features, the default): the button
    is a search button and rihla:open-chat opens the search page instead.
--}}
@if (! \App\Models\Setting::chatEnabled())
<div x-data @rihla:open-chat.window="location.href = '{{ route('search') }}' + ($event.detail && $event.detail.q ? '?q=' + encodeURIComponent($event.detail.q) : '')">
    @unless (request()->routeIs('search'))
    <a href="{{ route('search') }}" class="noor-chat-fab {{ ($chatFabRaised ?? false) ? 'raised' : '' }}" aria-label="{{ __('Search') }}">
        <x-app-icon name="search" :size="24" />
    </a>
    @endunless
</div>
@else
<div x-data="noorChat()" @rihla:open-chat.window="show($event.detail && $event.detail.q)" @keydown.escape.window="open && hide()">
    <button type="button" class="noor-chat-fab {{ ($chatFabRaised ?? false) ? 'raised' : '' }}" x-show="!open" @click="show()" aria-label="{{ __('Ask Rihla') }}">
        <x-app-icon name="message-circle" :size="24" />
        <span class="noor-chat-fab-dot" aria-hidden="true"><x-app-icon name="sparkles" :size="10" /></span>
    </button>

    <template x-teleport="body">
        <div x-show="open" x-cloak class="noor-chat" role="dialog" aria-modal="true" aria-label="{{ __('Ask Rihla') }}"
             x-transition:enter="noor-sheet-enter" x-transition:enter-start="noor-sheet-from" x-transition:leave="noor-sheet-enter" x-transition:leave-end="noor-sheet-from">
            <header class="noor-chat-head">
                <span class="noor-chat-avatar"><x-app-icon name="sparkles" :size="20" /></span>
                <span style="display: flex; flex-direction: column; flex-grow: 1; min-width: 0;">
                    <span class="noor-display" style="font-size: 20px; line-height: 1.2;">{{ __('Ask Rihla') }}</span>
                    <span style="font-size: 13px; color: var(--np-on-hero-muted);">{{ __('Answers from our lessons and guides') }}</span>
                </span>
                <button type="button" class="noor-hero-btn" @click="reset()" x-show="messages.length > 1" aria-label="{{ __('New chat') }}" title="{{ __('New chat') }}"><x-app-icon name="refresh" :size="18" /></button>
                <button type="button" class="noor-hero-btn" @click="hide()" aria-label="{{ __('Close chat') }}"><x-app-icon name="x" :size="20" /></button>
            </header>

            <div class="noor-chat-body" x-ref="body">
                <template x-for="(m, mi) in messages" :key="mi">
                    <div :class="m.from === 'me' ? 'noor-chat-row me' : 'noor-chat-row'">
                        <template x-if="m.from === 'me'">
                            <div class="noor-chat-bubble me" x-text="m.text"></div>
                        </template>
                        <template x-if="m.from === 'bot'">
                            <div style="display: flex; flex-direction: column; gap: 8px; min-width: 0; max-width: 100%;">
                                <div class="noor-chat-bubble" x-text="m.text"></div>
                                <template x-for="r in (m.results || [])" :key="r.href">
                                    <a :href="noorUrl(r.href)" class="noor-card noor-chat-result">
                                        <span style="display: flex; align-items: center; gap: 10px;">
                                            <span class="noor-icon-tile" style="width: 32px; height: 32px; border-radius: 9px;" x-html="noorIcon(kinds[r.doc.k].icon, 16)"></span>
                                            <span style="display: flex; flex-direction: column; min-width: 0; flex-grow: 1;">
                                                <span style="font-size: 15px; font-weight: 800; line-height: 1.3;" x-html="r.titleHtml"></span>
                                                <span style="font-size: 12.5px; color: var(--np-text-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" x-text="r.doc.sub || kinds[r.doc.k].label"></span>
                                            </span>
                                            <span style="display: flex; color: var(--np-text-faint);"><x-app-icon name="chevron-right" :size="16" /></span>
                                        </span>
                                        <span x-show="r.snippetHtml" class="noor-search-snippet" style="font-size: 13.5px;" x-html="r.snippetHtml"></span>
                                    </a>
                                </template>
                                <template x-if="m.total > (m.results || []).length">
                                    <a :href="noorUrl('/search?q=' + encodeURIComponent(m.query))" class="noor-pill-link" style="align-self: flex-start;" x-text="t('See all :count results', { count: m.total })"></a>
                                </template>
                                <template x-if="m.mentor && {{ \App\Models\Setting::mentorsEnabled() ? 'true' : 'false' }}">
                                    <a href="{{ route('mentors') }}" class="noor-pill-link" style="align-self: flex-start;"><x-app-icon name="users" :size="14" /><span>{{ __('Find a mentor') }}</span></a>
                                </template>
                            </div>
                        </template>
                    </div>
                </template>

                <template x-if="thinking">
                    <div class="noor-chat-row"><div class="noor-chat-bubble noor-chat-typing" aria-label="{{ __('Searching…') }}"><span></span><span></span><span></span></div></div>
                </template>

                {{-- Starter questions until the person has asked something. --}}
                <template x-if="messages.length <= 1 && !thinking">
                    <div style="display: flex; flex-wrap: wrap; gap: 8px; padding: 4px 0 0 44px;">
                        @foreach ([__('How do I make wudu?'), __('How do I pray?'), __('What breaks the fast?'), __('What is the shahada?')] as $starter)
                            <button type="button" class="noor-pill-link" style="border: none; font-family: inherit; cursor: pointer; height: auto; min-height: 36px; padding: 6px 14px; text-align: left;" @click="send(@js($starter))">{{ $starter }}</button>
                        @endforeach
                    </div>
                </template>
            </div>

            <p class="noor-chat-note">{{ __('Answers come from Rihla lessons. For your own situation, please ask an imam or a mentor.') }}</p>

            <form class="noor-chat-input" @submit.prevent="send(input)">
                <input x-ref="input" x-model="input" type="text" enterkeyhint="send" autocomplete="off" maxlength="200"
                       placeholder="{{ __('Ask a question…') }}" aria-label="{{ __('Ask a question…') }}">
                <button type="submit" :disabled="!input.trim() || thinking" aria-label="{{ __('Send') }}"><x-app-icon name="send" :size="20" /></button>
            </form>
        </div>
    </template>
</div>

<script>
    function noorChat() {
        const KEY = 'rihla-chat-v1';
        const greeting = () => ({ from: 'bot', text: t('Assalamu alaikum! Ask me anything about Islam — I will look through our lessons and guides for you.') });

        return {
            open: false,
            input: '',
            thinking: false,
            kinds: noorSearchEngine.kinds(),
            // Kept for this visit (it survives moving between pages, not closing the app).
            messages: (() => { try { return JSON.parse(sessionStorage.getItem(KEY)) || [greeting()]; } catch (e) { return [greeting()]; } })(),

            show(question) {
                this.open = true;
                document.documentElement.style.overflow = 'hidden';
                noorSearchEngine.load().catch(() => {});
                this.$nextTick(() => { this.scrollDown(); if (question) this.send(question); else this.$refs.input.focus(); });
            },
            hide() {
                this.open = false;
                document.documentElement.style.overflow = '';
            },
            reset() {
                this.messages = [greeting()];
                this.save();
            },
            save() {
                try { sessionStorage.setItem(KEY, JSON.stringify(this.messages.slice(-30))); } catch (e) {}
            },
            scrollDown() {
                const body = this.$refs.body;
                if (body) body.scrollTop = body.scrollHeight;
            },

            async send(text) {
                const question = String(text || '').trim();
                if (!question || this.thinking) return;
                this.input = '';
                this.messages.push({ from: 'me', text: question });
                this.thinking = true;
                this.$nextTick(() => this.scrollDown());

                let reply;
                try {
                    // A short pause so the answer doesn't flash in before the question is read.
                    await Promise.all([noorSearchEngine.load(), new Promise(r => setTimeout(r, 450))]);
                    const all = noorSearchEngine.search(question);
                    if (all.results.length) {
                        reply = {
                            from: 'bot',
                            text: all.partial ? t('I couldn\'t find all of that, but these may help:') : t('Here is what I found in our lessons:'),
                            // Only what the card shows, so the saved chat stays small.
                            results: all.results.slice(0, 4).map(r => ({ doc: { k: r.doc.k, sub: r.doc.sub }, titleHtml: r.titleHtml, snippetHtml: r.snippetHtml, href: r.href })),
                            total: all.results.length,
                            query: question,
                        };
                    } else {
                        noorSearchEngine.reportMiss(question);
                        reply = { from: 'bot', text: t('I couldn\'t find that in our lessons yet. I\'ve passed your question on so our teachers can add it. A mentor near you can also help.'), mentor: {{ auth()->check() ? 'true' : 'false' }} };
                    }
                } catch (e) {
                    reply = { from: 'bot', text: navigator.onLine ? noorErrorMessage(e) : t('Search needs the internet the first time. Connect once and it will work offline after that.') };
                }
                this.thinking = false;
                this.messages.push(reply);
                this.save();
                this.$nextTick(() => this.scrollDown());
            },
        };
    }
</script>
@endif
