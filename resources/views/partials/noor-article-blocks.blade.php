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
            <p :style="'margin:0; color: var(--np-text-muted); ' + (block.lead ? 'font-size:19px; line-height:1.6; color:var(--np-text);' : 'font-size:17px; line-height:1.65;')" x-text="block.text"></p>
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
            <figure style="margin: 0; display: flex; flex-direction: column; gap: 10px;">
                <template x-if="block.embed_url">
                    <div style="position: relative; width: 100%; aspect-ratio: 16 / 9; border-radius: 16px; overflow: hidden; background: var(--np-surface);">
                        <iframe :src="block.embed_url" title="{{ __('Video') }}" loading="lazy" allow="accelerometer; encrypted-media; gyroscope; picture-in-picture; fullscreen" allowfullscreen style="position: absolute; inset: 0; width: 100%; height: 100%; border: 0;"></iframe>
                    </div>
                </template>
                <template x-if="!block.embed_url && block.poster">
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
                <p style="font-size: 17px; line-height: 1.65; color: var(--np-text-muted); margin: 0;" x-text="block.text"></p>
                <template x-if="block.image">
                    <img loading="lazy" decoding="async" :src="block.image" alt="" style="width: 100%; max-height: 260px; object-fit: cover; border-radius: 16px; display: block;">
                </template>
            </section>
        </template>

        <template x-if="block.type === 'divider'">
            <div style="height: 1px; background: var(--np-surface-2);"></div>
        </template>

        <template x-if="block.type === 'image'">
            <figure style="margin: 0; display: flex; flex-direction: column; gap: 10px;">
                <img loading="lazy" decoding="async" :src="block.url" style="width: 100%; height: 200px; object-fit: cover; border-radius: 16px; display: block;">
                <figcaption x-show="block.caption" style="font-size: 13px; line-height: 1.45; color: var(--np-text-muted); margin: 0;" x-text="block.caption"></figcaption>
            </figure>
        </template>

        <template x-if="block.type === 'note'">
            <div style="display: flex; flex-direction: column; gap: 6px; padding: 16px 0; border-top: 1px solid var(--np-primary); border-bottom: 1px solid var(--np-primary);">
                <span style="font-size: 12px; font-weight: 800; letter-spacing: 1px; text-transform: uppercase; color: var(--np-primary-text);" x-text="block.label || t('Good to know')"></span>
                <p style="font-size: 16px; line-height: 1.65; color: var(--np-text-muted); margin: 0;" x-text="block.text"></p>
            </div>
        </template>

        <template x-if="block.type === 'arabic'">
            <div style="display: flex; flex-direction: column; gap: 10px;">
                <p lang="ar" dir="rtl" class="noor-arabic" style="margin: 0; color: var(--np-primary-text); text-align: right;" x-text="block.arabic"></p>
                <p style="font-size: 17px; line-height: 1.65; color: var(--np-text-muted); margin: 0; font-style: italic;" x-text="block.transliteration"></p>
                <p style="font-size: 17px; line-height: 1.65; color: var(--np-text-muted); margin: 0;" x-text="'“' + block.translation + '”'"></p>
                <p x-show="block.citation" style="font-size: 13px; line-height: 1.45; margin: 0; font-weight: 700; color: var(--np-primary-text);" x-text="block.citation"></p>
            </div>
        </template>

        <template x-if="block.type === 'list'">
            <ul style="margin: 0; padding-left: 20px; display: flex; flex-direction: column; gap: 10px; font-size: 17px; line-height: 1.6; color: var(--np-text-muted);">
                <template x-for="(item, ii) in block.items" :key="ii">
                    <li><b x-show="item.bold" style="color: var(--np-text);" x-text="item.bold + ' '"></b><span x-text="item.text"></span></li>
                </template>
            </ul>
        </template>

    </div>
</template>
