{{-- Renders a Lesson/Guide article. $blocks / $cover are Alpine expressions. --}}
<template x-for="(block, bi) in ({{ $blocks }})" :key="bi">
    {{-- id b<n>: search results link straight to the matching block (#b12). --}}
    <div :id="'b' + bi" x-init="noorRevealBlock($el, bi)">
        <template x-if="block.type === 'hero'">
            <div style="position: relative; margin: -22px -22px 0; padding: 120px 22px 26px; background: var(--np-hero); color: var(--np-on-hero); border-radius: 0 0 28px 28px; overflow: hidden;">
                <img loading="lazy" decoding="async" :src="block.image || ({{ $cover }})" alt="" style="position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; opacity: 0.35;">
                <div style="position: absolute; inset: 0; background: linear-gradient(180deg, transparent 0%, var(--np-hero) 85%);"></div>
                <div style="position: relative; display: flex; flex-direction: column; gap: 10px;">
                    <span class="noor-eyebrow" x-text="block.eyebrow"></span>
                    <h1 class="noor-display" style="margin: 0; font-size: 32px; line-height: 1.12;" x-text="block.title"></h1>
                    <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                        <span class="noor-hero-chip" :style="{ display: (block.read_time) ? 'flex' : 'none' }" style="height: 30px; font-size: 13px;"><x-app-icon name="clock" :size="14" /><span x-text="block.read_time"></span></span>
                        <span class="noor-hero-chip" :style="{ display: (block.has_video) ? 'flex' : 'none' }" style="height: 30px; font-size: 13px;"><x-app-icon name="play" :size="12" />{{ __('Video') }}</span>
                        <span class="noor-hero-chip" :style="{ display: (block.steps) ? 'flex' : 'none' }" style="height: 30px; font-size: 13px;"><x-app-icon name="droplet" :size="14" /><span x-text="t(':count steps', { count: block.steps })"></span></span>
                    </div>
                </div>
            </div>
        </template>

        <template x-if="block.type === 'paragraph'">
            <p :style="'margin:0; color: var(--np-text-muted); ' + (block.lead ? 'font-size:19px; line-height:1.6; color:var(--np-text);' : 'font-size:17px; line-height:1.65;')" x-html="noorRich(block.text)"></p>
        </template>

        <template x-if="block.type === 'heading'">
            <h2 class="noor-display" style="margin: 0; font-size: 25px; line-height: 1.15; letter-spacing: -0.3px;" x-text="block.text"></h2>
        </template>

        <template x-if="block.type === 'quote'">
            <blockquote style="margin: 4px 0; padding: 0; display: flex; flex-direction: column; gap: 10px;">
                <span class="noor-display" style="font-size: 56px; line-height: 0.6; color: var(--np-accent);">&ldquo;</span>
                <p class="noor-display" style="margin: 0; font-weight: 600; font-size: 22px; line-height: 1.4;" x-text="block.text"></p>
                <cite style="font-style: normal; font-size: 13px; font-weight: 700; color: var(--np-primary-text);" x-text="block.citation"></cite>
            </blockquote>
        </template>

        <template x-if="block.type === 'video'">
            <figure style="margin: 0; display: flex; flex-direction: column; gap: 10px;" x-data="{ online: navigator.onLine }" @online.window="online = true" @offline.window="online = false">
                <template x-if="block.video_file">
                    <video :src="block.video_file" :poster="block.poster" controls preload="none" playsinline class="noor-video"></video>
                </template>
                <template x-if="!block.video_file && block.embed_url">
                    <div style="position: relative; width: 100%; aspect-ratio: 16 / 9; border-radius: 16px; overflow: hidden; background: var(--np-surface);">
                        <iframe x-show="online" :src="block.embed_url" title="{{ __('Video') }}" loading="lazy" allow="accelerometer; encrypted-media; gyroscope; picture-in-picture; fullscreen" allowfullscreen style="position: absolute; inset: 0; width: 100%; height: 100%; border: 0;"></iframe>
                        <div x-show="!online" style="position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 8px; padding: 16px; text-align: center; color: var(--np-text-muted); font-size: 14px;">
                            <x-app-icon name="wifi-off" :size="24" />
                            <span>{{ __('Connect to the internet to watch this video.') }}</span>
                        </div>
                    </div>
                </template>
                <template x-if="!block.video_file && !block.embed_url && block.poster">
                    <img loading="lazy" decoding="async" :src="block.poster" alt="" style="width: 100%; height: 200px; object-fit: cover; border-radius: 16px; display: block;">
                </template>
                <figcaption :style="{ display: (block.caption || block.duration) ? 'flex' : 'none' }" style="font-size: 13px; line-height: 1.45; color: var(--np-text-muted); margin: 0; display: flex; gap: 8px;">
                    <span style="flex-grow: 1;" x-text="block.caption"></span>
                    <span x-show="block.duration" style="font-weight: 700;" x-text="block.duration"></span>
                </figcaption>
            </figure>
        </template>

        <template x-if="block.type === 'step'">
            <section style="display: flex; flex-direction: column; gap: 10px;">
                <div style="display: flex; align-items: baseline; gap: 12px;">
                    <span class="noor-display" style="font-size: 34px; line-height: 1; color: var(--np-accent); min-width: 30px;" x-text="block.number"></span>
                    <h3 class="noor-display" style="margin: 0; font-size: 20px; flex-grow: 1;" x-text="block.title"></h3>
                    <span style="font-size: 12px; font-weight: 800; letter-spacing: 0.5px; color: var(--np-primary-text); white-space: nowrap;" x-text="block.badge"></span>
                </div>
                <p style="font-size: 17px; line-height: 1.65; color: var(--np-text-muted); margin: 0;" x-html="noorRich(block.text)"></p>
                <template x-if="block.image">
                    <img loading="lazy" decoding="async" :src="block.image" :alt="block.title || ''" class="noor-photo" style="max-height: 360px;" @click="noorZoom(block.image)">
                </template>
            </section>
        </template>

        <template x-if="block.type === 'divider'">
            <div style="height: 1px; background: var(--np-surface-2);"></div>
        </template>

        <template x-if="block.type === 'image'">
            <figure style="margin: 0; display: flex; flex-direction: column; gap: 10px;">
                <img loading="lazy" decoding="async" :src="block.url" :alt="block.alt || block.caption || ''" class="noor-photo" @click="noorZoom(block.url)">
                <figcaption x-show="block.caption" style="font-size: 13px; line-height: 1.45; color: var(--np-text-muted); margin: 0;" x-text="block.caption"></figcaption>
            </figure>
        </template>

        <template x-if="block.type === 'note'">
            <div style="display: flex; flex-direction: column; gap: 6px; padding: 16px 0; border-top: 1px solid var(--np-primary); border-bottom: 1px solid var(--np-primary);">
                <span style="font-size: 12px; font-weight: 800; letter-spacing: 1px; text-transform: uppercase; color: var(--np-primary-text);" x-text="block.label || t('Good to know')"></span>
                <p style="font-size: 16px; line-height: 1.65; color: var(--np-text-muted); margin: 0;" x-html="noorRich(block.text)"></p>
            </div>
        </template>

        <template x-if="block.type === 'arabic'">
            <div style="display: flex; flex-direction: column; gap: 10px;">
                <p lang="ar" dir="rtl" class="noor-arabic" style="margin: 0; color: var(--np-primary-text); text-align: right;" x-text="block.arabic"></p>
                <p style="font-size: 17px; line-height: 1.65; color: var(--np-text-muted); margin: 0; font-style: italic;" x-text="block.transliteration"></p>
                <p style="font-size: 17px; line-height: 1.65; color: var(--np-text-muted); margin: 0;" x-text="'“' + block.translation + '”'"></p>
                <p x-show="block.citation" style="font-size: 13px; line-height: 1.45; margin: 0; font-weight: 700; color: var(--np-primary-text);" x-text="block.citation"></p>
                {{-- Hear it said: a compact player for learning the pronunciation. --}}
                <template x-if="block.audio">
                    <div x-data="noorAudio()" style="display: flex; align-items: center; gap: 10px;">
                        @include('partials.noor-audio-element', ['src' => 'block.audio'])
                        <button type="button" class="noor-listen-btn" @click="toggle()" :aria-pressed="playing">
                            <span x-show="!playing" style="display: flex;"><x-app-icon name="volume" :size="18" /></span>
                            <span x-show="playing" style="display: flex;"><x-app-icon name="pause" :size="16" /></span>
                            <span x-text="playing ? t('Pause') : t('Listen')"></span>
                        </button>
                        <button type="button" class="noor-rate-btn" @click="cycleRate()" :aria-label="t('Speed')" x-text="rate + '×'"></button>
                    </div>
                </template>
            </div>
        </template>

        <template x-if="block.type === 'audio'">
            <div style="display: flex; flex-direction: column; gap: 10px;">
                <div class="noor-audio" x-data="noorAudio()">
                    @include('partials.noor-audio-element', ['src' => 'block.audio'])
                    <button type="button" class="noor-audio-btn" @click="toggle()" :aria-label="playing ? t('Pause') : t('Play')">
                        <span x-show="!playing" style="display: flex; margin-left: 3px;"><x-app-icon name="play" :size="20" /></span>
                        <span x-show="playing" style="display: flex;"><x-app-icon name="pause" :size="20" /></span>
                    </button>
                    <div style="flex-grow: 1; min-width: 0; display: flex; flex-direction: column; gap: 8px;">
                        <span style="font-weight: 700; font-size: 15px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" x-text="block.title || t('Listen')"></span>
                        <div class="noor-audio-bar" @click="seek($event)" role="slider" :aria-valuenow="Math.round(current)" aria-valuemin="0" :aria-valuemax="Math.round(duration)" :aria-label="block.title || t('Listen')">
                            <span :style="'width:' + (duration ? (current / duration) * 100 : 0) + '%'"></span>
                        </div>
                        <div style="display: flex; justify-content: space-between; align-items: center; font-size: 12px; font-weight: 700; color: var(--np-text-muted);">
                            <span x-text="failed ? t('This recording needs an internet connection.') : time(current) + ' / ' + time(duration)"></span>
                            <button type="button" class="noor-rate-btn" @click="cycleRate()" :aria-label="t('Speed')" x-text="rate + '×'"></button>
                        </div>
                    </div>
                </div>
                <template x-if="block.transcript">
                    <details class="noor-faq">
                        <summary><span>{{ __('Show the words') }}</span><x-app-icon name="chevron-down" :size="18" /></summary>
                        <p x-html="noorRich(block.transcript)"></p>
                    </details>
                </template>
            </div>
        </template>

        <template x-if="block.type === 'gallery'">
            <figure style="margin: 0; display: flex; flex-direction: column; gap: 10px;" x-data="{ at: 0 }">
                <div class="noor-gallery" @scroll.debounce.60ms="at = Math.round($el.scrollLeft / (($el.querySelector('img') || {}).offsetWidth + 10 || 1))">
                    <template x-for="(src, gi) in block.images" :key="gi">
                        <img loading="lazy" decoding="async" :src="src" alt="" @click="noorZoom(block.images, gi)">
                    </template>
                </div>
                <figcaption style="display: flex; gap: 8px; font-size: 13px; line-height: 1.45; color: var(--np-text-muted);">
                    <span style="flex-grow: 1;" x-text="block.caption"></span>
                    <span style="font-weight: 700; white-space: nowrap;" x-text="(at + 1) + ' / ' + block.images.length"></span>
                </figcaption>
            </figure>
        </template>

        <template x-if="block.type === 'file'">
            <a class="noor-card noor-file" :href="block.file" target="_blank" rel="noopener">
                <span class="noor-file-icon"><x-app-icon name="file-text" :size="22" /></span>
                <span style="flex-grow: 1; min-width: 0; display: flex; flex-direction: column; gap: 2px;">
                    <span style="font-weight: 700; font-size: 15px;" x-text="block.title || block.file_name"></span>
                    <span style="font-size: 12px; color: var(--np-text-muted);" x-text="'PDF' + (block.file_size ? ' · ' + noorFileSize(block.file_size) : '')"></span>
                </span>
                <span style="display: flex; color: var(--np-primary-text);"><x-app-icon name="download" :size="20" /></span>
            </a>
        </template>

        <template x-if="block.type === 'flashcards'">
            <section style="display: flex; flex-direction: column; gap: 10px;">
                <h3 x-show="block.title" class="noor-display" style="margin: 0; font-size: 20px;" x-text="block.title"></h3>
                <span style="font-size: 13px; color: var(--np-text-muted); display: flex; align-items: center; gap: 6px;"><x-app-icon name="rotate-ccw" :size="14" />{{ __('Tap a card to flip it') }}</span>
                <div class="noor-flip-track">
                    <template x-for="(card, ci) in block.cards" :key="ci">
                        <button type="button" class="noor-flip" x-data="{ flipped: false }" :class="flipped && 'is-flipped'" @click="flipped = !flipped" :aria-pressed="flipped">
                            <span class="noor-flip-inner">
                                <span class="noor-flip-face" :class="noorIsArabic(card.front) && 'noor-arabic'" :dir="noorIsArabic(card.front) ? 'rtl' : null" x-text="card.front"></span>
                                <span class="noor-flip-face noor-flip-back" :class="noorIsArabic(card.back) && 'noor-arabic'" :dir="noorIsArabic(card.back) ? 'rtl' : null" x-text="card.back"></span>
                            </span>
                        </button>
                    </template>
                </div>
            </section>
        </template>

        <template x-if="block.type === 'accordion'">
            <section style="display: flex; flex-direction: column; gap: 8px;">
                <h3 x-show="block.title" class="noor-display" style="margin: 0 0 2px; font-size: 20px;" x-text="block.title"></h3>
                <template x-for="(item, ai) in block.items" :key="ai">
                    <details class="noor-faq">
                        <summary><span x-text="item.title"></span><x-app-icon name="chevron-down" :size="18" /></summary>
                        <p x-html="noorRich(item.text)"></p>
                    </details>
                </template>
            </section>
        </template>

        {{-- Practice question in the middle of the lesson; not graded. --}}
        <template x-if="block.type === 'check'">
            <section class="noor-card" style="border-radius: 16px; padding: 16px; display: flex; flex-direction: column; gap: 10px;" x-data="{ picked: null }">
                <span class="noor-eyebrow" style="color: var(--np-primary-text);">{{ __('Quick check') }}</span>
                <p class="noor-display" style="margin: 0; font-size: 19px; line-height: 1.35;" x-text="block.question"></p>
                <template x-for="(option, oi) in block.options" :key="oi">
                    <button type="button" class="noor-option" :disabled="picked !== null" @click="picked = oi"
                        :class="picked === null ? '' : (oi === block.correct ? 'correct' : (picked === oi ? 'wrong' : 'muted'))">
                        <span class="noor-option-letter" x-text="'ABCD'[oi]"></span>
                        <span style="flex-grow: 1;" x-text="option"></span>
                    </button>
                </template>
                <div x-show="picked !== null" role="status" style="display: flex; flex-direction: column; gap: 8px;">
                    <p style="margin: 0; font-size: 15px; line-height: 1.5;">
                        <b :style="'color: var(' + (picked === block.correct ? '--np-success' : '--np-danger') + ')'" x-text="picked === block.correct ? t('Correct!') : t('Not quite.')"></b>
                        <span style="color: var(--np-text-muted);" x-text="block.explanation"></span>
                    </p>
                    <button type="button" x-show="picked !== block.correct" @click="picked = null" class="noor-rate-btn" style="align-self: flex-start; padding: 0 14px;">{{ __('Try again') }}</button>
                </div>
            </section>
        </template>

        <template x-if="block.type === 'list'">
            <ul style="margin: 0; padding-left: 20px; display: flex; flex-direction: column; gap: 10px; font-size: 17px; line-height: 1.6; color: var(--np-text-muted);">
                <template x-for="(item, ii) in block.items" :key="ii">
                    <li><b x-show="item.bold" style="color: var(--np-text);" x-text="item.bold + ' '"></b><span x-html="noorRich(item.text)"></span></li>
                </template>
            </ul>
        </template>

    </div>
</template>
