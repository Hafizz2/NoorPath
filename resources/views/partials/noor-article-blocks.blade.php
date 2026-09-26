{{-- Renders a Lesson/Guide article. $blocks / $cover are Alpine expressions. --}}
<template x-for="(block, bi) in ({{ $blocks }})" :key="bi">
    <div>
        <template x-if="block.type === 'hero'">
            <div style="position: relative; height: 300px; margin: 0 -22px;">
                <img loading="lazy" decoding="async" :src="block.image || ({{ $cover }})" style="width: 100%; height: 300px; object-fit: cover; display: block;">
                <div style="position: absolute; inset: 0; background: linear-gradient(180deg, rgba(13,10,31,0.2) 0%, rgba(13,10,31,0.35) 45%, #0D0A1F 100%);"></div>
                <div style="position: absolute; left: 22px; right: 22px; bottom: 6px; display: flex; flex-direction: column; gap: 10px;">
                    <span style="font-size: 12px; font-weight: 800; letter-spacing: 1.2px; text-transform: uppercase; color: var(--np-gold-soft);" x-text="block.eyebrow"></span>
                    <h1 class="noor-display" style="margin: 0; font-size: 34px; line-height: 1.05; letter-spacing: -0.8px;" x-text="block.title"></h1>
                    <div style="display: flex; align-items: center; gap: 14px; font-size: 13px; font-weight: 700; color: var(--np-text-muted); flex-wrap: wrap;">
                        <span :style="{ display: (block.read_time) ? 'flex' : 'none' }" style="display: flex; align-items: center; gap: 5px;"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3 2"></path></svg><span x-text="block.read_time"></span></span>
                        <span :style="{ display: (block.has_video) ? 'flex' : 'none' }" style="display: flex; align-items: center; gap: 5px;"><svg width="13" height="13" viewBox="0 0 24 24" fill="rgba(255,255,255,0.74)" aria-hidden="true"><path d="M8 5v14l11-7z"></path></svg>{{ __('Video') }}</span>
                        <span :style="{ display: (block.steps) ? 'flex' : 'none' }" style="display: flex; align-items: center; gap: 5px;"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3s6 6.5 6 11a6 6 0 0 1-12 0c0-4.5 6-11 6-11z"></path></svg><span x-text="block.steps + ' steps'"></span></span>
                    </div>
                </div>
            </div>
        </template>

        <template x-if="block.type === 'paragraph'">
            <p :style="'margin:0; color: rgba(255,255,255,0.88); ' + (block.lead ? 'font-size:19px; line-height:1.6; color:#fff;' : 'font-size:17px; line-height:1.65;')" x-text="block.text"></p>
        </template>

        <template x-if="block.type === 'heading'">
            <h2 class="noor-display" style="margin: 0; font-size: 25px; line-height: 1.15; letter-spacing: -0.3px;" x-text="block.text"></h2>
        </template>

        <template x-if="block.type === 'quote'">
            <blockquote style="margin: 4px 0; padding: 0; display: flex; flex-direction: column; gap: 10px;">
                <span class="noor-display" style="font-size: 56px; line-height: 0.6; color: var(--np-gold);">&ldquo;</span>
                <p class="noor-display" style="margin: 0; font-weight: 600; font-size: 22px; line-height: 1.4;" x-text="block.text"></p>
                <cite style="font-style: normal; font-size: 13px; font-weight: 700; color: var(--np-emerald-light-2);" x-text="block.citation"></cite>
            </blockquote>
        </template>

        <template x-if="block.type === 'video'">
            <figure style="margin: 0; display: flex; flex-direction: column; gap: 10px;">
                <template x-if="block.embed_url">
                    <div style="position: relative; width: 100%; aspect-ratio: 16 / 9; border-radius: 22px; overflow: hidden; background: #000;">
                        <iframe :src="block.embed_url" title="{{ __('Video') }}" loading="lazy" allow="accelerometer; encrypted-media; gyroscope; picture-in-picture; fullscreen" allowfullscreen style="position: absolute; inset: 0; width: 100%; height: 100%; border: 0;"></iframe>
                    </div>
                </template>
                <template x-if="!block.embed_url && block.poster">
                    <img loading="lazy" decoding="async" :src="block.poster" alt="" style="width: 100%; height: 200px; object-fit: cover; border-radius: 22px; display: block;">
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
                    <span class="noor-display" style="font-size: 34px; line-height: 1; color: var(--np-gold); min-width: 30px;" x-text="block.number"></span>
                    <h3 class="noor-display" style="margin: 0; font-size: 20px; flex-grow: 1;" x-text="block.title"></h3>
                    <span style="font-size: 12px; font-weight: 800; letter-spacing: 0.5px; color: var(--np-emerald-light-2); white-space: nowrap;" x-text="block.badge"></span>
                </div>
                <p style="font-size: 17px; line-height: 1.65; color: rgba(255,255,255,0.88); margin: 0;" x-text="block.text"></p>
                <template x-if="block.image">
                    <img loading="lazy" decoding="async" :src="block.image" alt="" style="width: 100%; max-height: 260px; object-fit: cover; border-radius: 20px; display: block;">
                </template>
            </section>
        </template>

        <template x-if="block.type === 'divider'">
            <div style="height: 1px; background: rgba(255,255,255,0.14);"></div>
        </template>

        <template x-if="block.type === 'image'">
            <figure style="margin: 0; display: flex; flex-direction: column; gap: 10px;">
                <img loading="lazy" decoding="async" :src="block.url" style="width: 100%; height: 200px; object-fit: cover; border-radius: 22px; display: block;">
                <figcaption x-show="block.caption" style="font-size: 13px; line-height: 1.45; color: var(--np-text-muted); margin: 0;" x-text="block.caption"></figcaption>
            </figure>
        </template>

        <template x-if="block.type === 'note'">
            <div style="display: flex; flex-direction: column; gap: 6px; padding: 16px 0; border-top: 1px solid rgba(110,231,183,0.35); border-bottom: 1px solid rgba(110,231,183,0.35);">
                <span style="font-size: 12px; font-weight: 800; letter-spacing: 1px; text-transform: uppercase; color: var(--np-emerald-light-2);" x-text="block.label || t('Good to know')"></span>
                <p style="font-size: 16px; line-height: 1.65; color: rgba(255,255,255,0.88); margin: 0;" x-text="block.text"></p>
            </div>
        </template>

        <template x-if="block.type === 'arabic'">
            <div style="display: flex; flex-direction: column; gap: 10px;">
                <p lang="ar" dir="rtl" class="noor-arabic" style="margin: 0; color: var(--np-gold-soft); text-align: right;" x-text="block.arabic"></p>
                <p style="font-size: 17px; line-height: 1.65; color: rgba(255,255,255,0.88); margin: 0; font-style: italic;" x-text="block.transliteration"></p>
                <p style="font-size: 17px; line-height: 1.65; color: rgba(255,255,255,0.88); margin: 0;" x-text="'“' + block.translation + '”'"></p>
                <p x-show="block.citation" style="font-size: 13px; line-height: 1.45; margin: 0; font-weight: 700; color: var(--np-emerald-light-2);" x-text="block.citation"></p>
            </div>
        </template>

        <template x-if="block.type === 'list'">
            <ul style="margin: 0; padding-left: 20px; display: flex; flex-direction: column; gap: 10px; font-size: 17px; line-height: 1.6; color: rgba(255,255,255,0.88);">
                <template x-for="(item, ii) in block.items" :key="ii">
                    <li><b x-show="item.bold" style="color: #fff;" x-text="item.bold + ' '"></b><span x-text="item.text"></span></li>
                </template>
            </ul>
        </template>

    </div>
</template>
