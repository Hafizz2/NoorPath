@extends('layouts.noor-app')

@section('title', __('Journey').' · Rihla')

@php $navActive = 'journey'; $chatFabRaised = true; /* above the "continue" bar */ @endphp

@section('content')
<div x-data="journeyMap({{ $pathId }})" x-init="load()" style="margin: -20px -20px 0; padding: 16px 16px 0; box-sizing: border-box;"
    @scroll.window.throttle.60ms="compact = $refs.hero.getBoundingClientRect().bottom < 70">

    {{-- Once the big header scrolls away, a slim bar keeps the progress in view above the map. --}}
    <div x-show="compact && path" x-cloak x-transition.opacity.duration.150ms class="noor-journey-bar">
        <a href="{{ route('home') }}" class="noor-hero-btn" style="width: 38px; height: 38px;" aria-label="{{ __('Back to home') }}"><x-app-icon name="chevron-left" :size="20" /></a>
        <div style="flex-grow: 1; min-width: 0; display: flex; flex-direction: column; gap: 3px;">
            <span class="noor-display" style="font-size: 17px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" x-text="path ? path.title : ''"></span>
            <span style="display: flex; align-items: center; gap: 12px; font-size: 13px; font-weight: 700; color: var(--np-on-hero-muted);">
                <span style="display: flex; align-items: center; gap: 4px;" :title="t('Completed')"><x-app-icon name="check-circle" :size="14" /><span x-text="completedTotal"></span></span>
                <span style="display: flex; align-items: center; gap: 4px;" :title="t('Remaining')"><x-app-icon name="clock" :size="14" /><span x-text="Math.max(0, lessonTotal - completedTotal)"></span></span>
                <span style="display: flex; align-items: center; gap: 4px;" :title="t('Gems')"><x-app-icon name="gem" :size="14" /><span x-text="gemsTotal"></span></span>
            </span>
        </div>
        <div :style="'width: 44px; height: 44px; border-radius: 50%; flex-shrink: 0; display: flex; align-items: center; justify-content: center; background: conic-gradient(var(--np-hero-accent) ' + (pathProgressPercent * 3.6) + 'deg, rgba(255,255,255,0.14) 0deg);'">
            <span style="width: 36px; height: 36px; border-radius: 50%; background: var(--np-hero); display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 800;" x-text="pathProgressPercent + '%'"></span>
        </div>
    </div>

    <section class="noor-hero-panel flat" x-ref="hero" style="margin: -16px -16px 24px;">
        <header style="display: flex; align-items: center; gap: 10px;">
            <a href="{{ route('home') }}" class="noor-hero-btn" aria-label="{{ __('Back to home') }}"><x-app-icon name="chevron-left" :size="22" /></a>
            <span class="noor-eyebrow" style="flex-grow: 1;">{{ __('Your journey') }}</span>
            <button type="button" @click="download()" :disabled="downloading" :aria-label="downloadLabel" :title="downloadLabel" class="noor-hero-btn" style="position: relative;"
                    :style="downloaded && !downloading ? { color: 'var(--np-hero-accent)' } : {}">
                <template x-if="downloading">
                    <span :style="'position: absolute; inset: 7px; border-radius: 50%; background: conic-gradient(var(--np-hero-accent) ' + (downloadProgress * 360) + 'deg, rgba(255,255,255,0.18) 0deg);'"></span>
                </template>
                <span x-show="downloading" style="position: absolute; inset: 11px; border-radius: 50%; background: var(--np-hero);"></span>
                <span x-show="!downloading && !downloaded" style="display: flex;"><x-app-icon name="download" :size="20" /></span>
                <span x-show="!downloading && downloaded" x-cloak style="display: flex;"><x-app-icon name="check-circle" :size="20" /></span>
            </button>
            <button type="button" @click="$dispatch('rihla:open-chat')" class="noor-hero-btn" aria-label="{{ __('Ask Rihla') }}"><x-app-icon name="search" :size="20" /></button>
        </header>

        <div style="display: flex; align-items: center; gap: 16px;">
            <div style="flex-grow: 1; min-width: 0; display: flex; flex-direction: column; gap: 4px;">
                <h1 class="noor-display" style="margin: 0; font-size: 30px; line-height: 1.15; overflow-wrap: anywhere;" x-text="path ? path.title : ''"></h1>
                <span class="noor-hero-sub" style="font-size: 14px;" x-text="chapters.length ? t(':count chapters', { count: chapters.length }) : ''"></span>
            </div>
            <div :style="'width: 76px; height: 76px; border-radius: 50%; flex-shrink: 0; display: flex; align-items: center; justify-content: center; background: conic-gradient(var(--np-hero-accent) ' + (pathProgressPercent * 3.6) + 'deg, rgba(255,255,255,0.14) 0deg);'">
                <span class="noor-display" style="width: 62px; height: 62px; border-radius: 50%; background: var(--np-hero); display: flex; align-items: center; justify-content: center; font-size: 19px;" x-text="pathProgressPercent + '%'"></span>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); border-radius: 16px; background: var(--np-hero-fill); padding: 12px 4px;">
            <div style="display: flex; flex-direction: column; padding: 0 10px;">
                <span class="noor-display" style="font-size: 20px;" x-text="completedTotal"></span>
                <span style="font-size: 13px; color: var(--np-on-hero-muted);">{{ __('Completed') }}</span>
            </div>
            <div style="display: flex; flex-direction: column; padding: 0 10px; border-left: 1px solid rgba(255,255,255,0.12);">
                <span class="noor-display" style="font-size: 20px;" x-text="Math.max(0, lessonTotal - completedTotal)"></span>
                <span style="font-size: 13px; color: var(--np-on-hero-muted);">{{ __('Remaining') }}</span>
            </div>
            <div style="display: flex; flex-direction: column; padding: 0 10px; border-left: 1px solid rgba(255,255,255,0.12);">
                <span class="noor-display" style="font-size: 20px; display: flex; align-items: center; gap: 4px;"><span x-text="gemsTotal"></span></span>
                <span style="font-size: 13px; color: var(--np-on-hero-muted);">{{ __('Gems') }}</span>
            </div>
        </div>
    </section>

    <template x-if="loading">
        <div>
            <div class="noor-skeleton" style="height: 400px; border-radius: 16px;"></div>
        </div>
    </template>

    <template x-if="!loading && path">
        <div x-cloak :style="'position: relative; height: ' + totalHeight + 'px;'">

            <svg :width="trackWidth" :height="totalHeight" :viewBox="'0 0 ' + trackWidth + ' ' + totalHeight" style="position: absolute; left: 0; top: 0;" aria-hidden="true">
                <path :d="roadPath" fill="none" stroke-width="3" stroke-linecap="round" stroke-dasharray="0.1 10" style="stroke: var(--np-text-faint)"></path>
                <path :d="trailPath" fill="none" stroke-width="3" stroke-linecap="round" style="stroke: var(--np-primary)"></path>
            </svg>

            {{-- Trophy at the very top --}}
            <div :style="'position: absolute; left: ' + edgeClamp(trophyX, 100) + 'px; top: ' + trophyY + 'px; width: 100px; height: 100px; border-radius: 24px; display: flex; align-items: center; justify-content: center;'" class="noor-card">
                <x-app-icon name="trophy" :size="48" style="color: var(--np-accent)" />
            </div>
            <span :style="'position: absolute; left: ' + edgeClamp(trophyX, 160) + 'px; top: ' + (trophyY + 108) + 'px; width: 160px; text-align: center; font-size: 13px; font-weight: 700; color: var(--np-text-muted);'">{{ __('Journey complete') }}</span>

            {{-- Chapter ribbons --}}
            <template x-for="chapter in chapters" :key="chapter.id">
                <div class="noor-card" :style="'position: absolute; left: ' + ribbonLeft(chapter) + 'px; top: ' + (chapter.y - 6) + 'px; width: ' + ribbonWidth() + 'px; height: 60px; box-sizing: border-box; padding: 0 10px 0 16px; border-radius: 16px; display: flex; align-items: center; gap: 10px;'">
                    <span style="display: flex; flex-direction: column; flex-grow: 1; min-width: 0;">
                        <span class="noor-eyebrow" style="font-size: 12px; letter-spacing: 0.5px; text-transform: none;" x-text="t('Chapter :number', { number: chapter.number })"></span>
                        <span class="noor-display" style="font-size: 15px; line-height: 1.2; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; overflow-wrap: anywhere;" x-text="chapter.title" :title="chapter.title"></span>
                    </span>
                    <span :style="'width: 40px; height: 40px; border-radius: 50%; flex-shrink: 0; display: flex; align-items: center; justify-content: center; background: conic-gradient(var(--np-primary) ' + (chapter.total ? chapter.completed / chapter.total * 360 : 0) + 'deg, var(--np-surface-2) 0deg);'"><span style="width: 32px; height: 32px; border-radius: 50%; background: var(--np-surface); display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 800;" x-text="chapter.completed + '/' + chapter.total"></span></span>
                </div>
            </template>

            {{-- Level nodes --}}
            <template x-for="(node, i) in nodes" :key="node.id">
                <div>
                    {{-- locked / chest / boss --}}
                    <template x-if="node.state === 'locked'">
                        <div :aria-label="t('Level :number', { number: i+1 }) + ', ' + t('locked')" :style="'position: absolute; left: ' + edgeClamp(node.x, 60) + 'px; top: ' + node.y + 'px; width: 60px; height: 60px; border-radius: 50%; box-sizing: border-box; display: flex; align-items: center; justify-content: center; background: var(--np-surface); border: 1.5px solid var(--np-border-strong); box-shadow: 0 0 0 5px var(--np-bg); color: var(--np-text-faint);'">
                            <x-app-icon name="book-open" :size="22" x-show="node.node_type === 'lesson'" />
                            <span style="position: absolute; right: -2px; bottom: -2px; width: 22px; height: 22px; border-radius: 50%; background: var(--np-surface); border: 1.5px solid var(--np-border-strong); display: flex; align-items: center; justify-content: center; color: var(--np-text-muted);"><x-app-icon name="lock" :size="11" /></span>
                            <x-app-icon name="gift" :size="24" x-show="node.node_type === 'chest'" style="color: var(--np-accent)" />
                            <x-app-icon name="zap" :size="24" x-show="node.node_type === 'boss'" style="color: var(--np-accent)" />
                            
                        </div>
                    </template>

                    <template x-if="node.state === 'locked'">
                        <span :style="'position: absolute; left: ' + edgeClamp(node.x, LABEL_WIDTH) + 'px; top: ' + (node.y + 66) + 'px; width: ' + LABEL_WIDTH + 'px; box-sizing: border-box; padding: 4px 8px; border-radius: 10px; background: var(--np-surface); border: 1px solid var(--np-border); text-align: center; font-size: 13px; font-weight: 700; color: var(--np-text-muted); overflow-wrap: anywhere; line-height: 1.25;'" x-text="node.title"></span>
                    </template>

                    {{-- completed --}}
                    <template x-if="node.state === 'completed'">
                        <div>
                            <div :style="'position: absolute; left: calc(' + node.x + '% - 31px); top: ' + (node.y + 54) + 'px; width: 62px; height: 22px; box-sizing: border-box; border-radius: 999px; background: var(--np-surface); border: 1px solid var(--np-border); display: flex; justify-content: center; align-items: center; gap: 1px; z-index: 3;'">
                                <template x-for="s in [0,1,2]" :key="s">
                                    <x-app-icon name="star-filled" :size="14" ::style="'color: ' + (s < node.stars ? 'var(--np-accent)' : 'var(--np-border-strong)')" />
                                </template>
                            </div>
                            <span :style="'position: absolute; left: ' + edgeClamp(node.x, LABEL_WIDTH) + 'px; top: ' + (node.y + 82) + 'px; width: ' + LABEL_WIDTH + 'px; box-sizing: border-box; padding: 4px 8px; border-radius: 10px; background: var(--np-surface); border: 1px solid var(--np-border); text-align: center; font-size: 13px; font-weight: 700; color: var(--np-text); overflow-wrap: anywhere; line-height: 1.25;'" x-text="node.title"></span>
                            <a :href="noorUrl('/lessons/' + node.id)" :aria-label="t('Level :number', { number: i+1 }) + ', ' + node.title + ', ' + t(':count stars', { count: node.stars })"
                               :style="'position: absolute; left: calc(' + node.x + '% - 32px); top: ' + node.y + 'px; width: 64px; height: 64px; border-radius: 50%; background: var(--np-primary); box-shadow: 0 0 0 5px var(--np-bg); display: flex; align-items: center; justify-content: center; font-size: 24px; color: var(--np-on-primary);'"
                               class="noor-display"><span x-text="i+1"></span><span style="position: absolute; right: -3px; top: -3px; width: 24px; height: 24px; border-radius: 50%; background: var(--np-accent); color: #0B1220; border: 2px solid var(--np-bg); display: flex; align-items: center; justify-content: center;"><x-app-icon name="check" :size="12" /></span></a>
                        </div>
                    </template>

                    {{-- current --}}
                    <template x-if="node.state === 'current'">
                        <div>
                            <div class="noor-pulse-ring" :style="'position: absolute; left: calc(' + node.x + '% - 57px); top: ' + node.y + 'px; width: 114px; height: 114px;'"></div>
                            <a :href="noorUrl('/lessons/' + node.id)" aria-label="{{ __('Current level — start') }}" data-current-node
                               :style="'position: absolute; left: calc(' + node.x + '% - 43px); top: ' + (node.y + 14) + 'px; width: 86px; height: 86px; border-radius: 50%; background: var(--np-accent); box-shadow: 0 0 0 6px var(--np-bg), 0 8px 24px rgba(201,154,62,0.35); display: flex; align-items: center; justify-content: center; font-size: 32px; color: var(--np-on-accent);'"
                               class="noor-display" x-text="i+1"></a>
                            <div :style="'position: absolute; left: ' + markerLeft(node) + 'px; top: ' + (node.y + 43) + 'px; width: 30px; height: 30px; border-radius: 50%; border: 2px solid var(--np-accent); box-sizing: border-box; background: var(--np-primary-soft); color: var(--np-primary-text); display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 800; '" aria-hidden="true" x-text="userInitial"></div>
                        </div>
                    </template>
                </div>
            </template>
        </div>
    </template>
    <template x-if="!loading && path && bar">
        <div x-cloak class="noor-card" style="position: fixed; left: 16px; right: 16px; bottom: calc(102px + env(safe-area-inset-bottom)); max-width: 420px; margin: 0 auto; box-sizing: border-box; padding: 10px 10px 10px 14px; border-radius: 16px; display: flex; align-items: center; gap: 12px; z-index: 30; animation: noorFadeInUp 0.3s ease-out;">
            <div style="display: flex; flex-direction: column; gap: 2px; flex-grow: 1; min-width: 0;">
                <span style="font-size: 12px; font-weight: 700; color: var(--np-primary-text);" x-text="bar.eyebrow"></span>
                <span style="font-weight: 800; font-size: 15px; line-height: 1.25; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" x-text="bar.title"></span>
            </div>
            <a :href="bar.href" class="noor-btn-primary" style="width: auto; height: 44px; padding: 0 16px; border-radius: 12px; flex-shrink: 0; font-size: 14px;">
                <x-app-icon name="play" :size="14" />
                <span x-text="bar.action"></span>
            </a>
        </div>
    </template>
</div>
@endsection

@section('scripts')
<script>
    function journeyMap(pathId) {
        return {
            path: null,
            loading: true,
            nodes: [],
            chapters: [],
            trackWidth: 350,
            totalHeight: 900,
            roadPath: '',
            trailPath: '',
            trophyX: 50,
            trophyY: 40,
            downloading: false,
            downloadProgress: 0,
            downloaded: !!noorDownloads.get(pathId),
            get downloadLabel() {
                if (this.downloading) return t('Saving for offline…');
                return this.downloaded ? t('Saved for offline — tap to update') : t('Download for offline');
            },
            async download() {
                if (this.downloading) return;
                if (!navigator.onLine) {
                    document.dispatchEvent(new CustomEvent('rihla:notice', { detail: { text: t('Connect to the internet to download.'), kind: 'offline', icon: 'wifi-off' } }));
                    return;
                }
                this.downloading = true;
                this.downloadProgress = 0;
                try {
                    await noorDownloads.path(pathId, (done, total) => { this.downloadProgress = total ? done / total : 0; });
                    this.downloaded = true;
                    document.dispatchEvent(new CustomEvent('rihla:notice', { detail: { text: t('Journey saved — it now works offline') } }));
                } catch (e) {
                    document.dispatchEvent(new CustomEvent('rihla:notice', { detail: { text: noorErrorMessage(e), kind: 'offline', icon: 'info' } }));
                } finally {
                    this.downloading = false;
                }
            },
            gemsTotal: {{ auth()->check() ? auth()->user()->gems_total : 0 }},
            userInitial: {{ Js::from(auth()->check() ? mb_substr(auth()->user()->name, 0, 1) : 'N') }},
            pathProgressPercent: 0,
            compact: false,
            LABEL_WIDTH: 150,
            completedTotal: 0,
            lessonTotal: 0,
            bar: null,

            async load() {
                try {
                    // Measure the real available width instead of assuming a
                    // fixed value — the SVG road and the percentage-positioned
                    // nodes must agree on the same width or the road drifts
                    // out of alignment (and can overflow) on narrower phones.
                    this.trackWidth = Math.max(280, this.$el.clientWidth - 32);

                    const res = await apiFetch('/api/v1/paths/' + pathId);
                    this.path = res.data;
                    noorApplyPendingLessons(this.path.levels);
                    this.build();
                    this.$nextTick(() => this.scrollToCurrent());
                } finally {
                    this.loading = false;
                }
            },

            /** How far below a lesson's circle its name label ends (labels sit under completed and locked lessons). */
            labelBottom(lesson) {
                if (lesson.state === 'current') return 100; // no label: just the big circle
                const top = lesson.state === 'completed' ? 82 : 66;
                return top + this.labelLines(lesson.title) * 16.25 + 10;
            },
            /** Lines a lesson name needs in its label, measured with the app's own font so long names show in full. */
            labelLines(title) {
                // Kept outside Alpine's reactive data: a proxied canvas context can't measure.
                const measure = (window.noorTextMeasure ??= document.createElement('canvas').getContext('2d'));
                measure.font = '700 13px ' + getComputedStyle(document.body).fontFamily;
                const available = this.LABEL_WIDTH - 18;
                let lines = 1, width = 0;
                for (const word of String(title || '').split(/\s+/).filter(Boolean)) {
                    const w = measure.measureText(word + ' ').width;
                    if (width > 0 && width + w > available) { lines++; width = 0; }
                    width += w;
                    while (width > available) { lines++; width -= available; } // one very long word
                }
                return lines;
            },

            build() {
                const gap = 130; // vertical space between two lessons within the same chapter (more under a long name)
                const chapterGap = 210; // extra space between chapters, to fit a ribbon with room to spare
                const trophyY = 170; // clears the map's own header (64px tall) with 100px+ to spare
                const topNodeY = trophyY + 220; // topmost (last) lesson, well clear of the trophy + its label

                const flat = [];
                this.path.levels.forEach((level, li) => {
                    level.lessons.forEach(lesson => flat.push({ ...lesson, levelIndex: li, levelTitle: level.title }));
                });

                let foundCurrent = false;
                flat.forEach(l => {
                    if (l.completed) { l.state = 'completed'; }
                    else if (!foundCurrent) { l.state = 'current'; foundCurrent = true; }
                    else { l.state = 'locked'; }
                });

                const total = flat.length;

                // Walk from the topmost lesson down to the first, growing y as we
                // go; a chapter boundary gets the wider chapterGap so its ribbon
                // has room, everything else gets the normal gap.
                // Each lesson's label hangs below it, so the space under a lesson grows with its name.
                // A chapter ribbon sits under the chapter's first lesson, below that lesson's label.
                flat.forEach(l => { l.ribbonOffset = Math.max(136, this.labelBottom(l) + 14); });
                const ys = new Array(total);
                ys[total - 1] = topNodeY;
                for (let i = total - 2; i >= 0; i--) {
                    const upper = flat[i + 1];
                    const stepGap = (flat[i].levelIndex !== upper.levelIndex)
                        ? Math.max(chapterGap, upper.ribbonOffset + 74)
                        : Math.max(gap, this.labelBottom(upper) + 26);
                    ys[i] = ys[i + 1] + stepGap;
                }

                this.totalHeight = total ? ys[0] + flat[0].ribbonOffset + 164 : 600; // first lesson + its chapter card, clear of the "continue" bar

                this.nodes = flat.map((l, i) => {
                    const x = 50 + 34 * Math.sin(i * 0.95);
                    const stars = l.quiz_score_percent >= 90 ? 3 : l.quiz_score_percent >= 75 ? 2 : l.quiz_score_percent > 0 ? 1 : (l.completed ? 1 : 0);
                    return { id: l.id, title: l.title, state: l.state, node_type: l.node_type || 'lesson', stars, x, y: ys[i] };
                });

                this.trophyX = this.nodes.length ? this.nodes[this.nodes.length - 1].x : 50;
                this.trophyY = trophyY;

                // Chapter ribbons: anchored to the START of each chapter — its
                // first (bottom-most, as you climb) lesson — sitting in the extra
                // room opened up below it, so each ribbon marks "chapter N begins
                // here" rather than floating above the chapter's last lesson.
                this.chapters = this.path.levels.map((level, li) => {
                    const lessonsInLevel = level.lessons;
                    const completedCount = lessonsInLevel.filter(l => l.completed).length;
                    const firstLessonGlobalIndex = flat.findIndex(l => l.id === lessonsInLevel[0]?.id);
                    const startNode = this.nodes[firstLessonGlobalIndex];
                    // In the chapterGap below the chapter's first lesson: clear of that lesson's circle,
                    // halo and label (~115px), and above the previous chapter's last lesson (+210px).
                    const midY = startNode ? startNode.y + flat[firstLessonGlobalIndex].ribbonOffset : topNodeY;
                    return {
                        id: level.id,
                        number: li + 1,
                        title: level.title,
                        completed: completedCount,
                        total: lessonsInLevel.length,
                        x: startNode ? startNode.x : 50,
                        y: midY,
                    };
                });

                // Winding road: one continuous bezier from the first lesson
                // (bottom) up through every node to the trophy (top). The trail
                // (progress) overlay is simply a prefix of these exact same
                // points — completed lessons are always a contiguous run from
                // the start, so the trail can never diverge from the road.
                const pts = this.nodes.map(n => ({ x: (n.x / 100) * this.trackWidth, y: n.y + 32 }));
                pts.push({ x: this.trophyX / 100 * this.trackWidth, y: this.trophyY + 100 });
                this.roadPath = this.bezier(pts);

                const completedNodeCount = this.nodes.filter(n => n.state === 'completed').length;
                this.trailPath = completedNodeCount > 1 ? this.bezier(pts.slice(0, completedNodeCount)) : '';

                const completedTotal = flat.filter(l => l.completed).length;
                this.pathProgressPercent = total > 0 ? Math.round((completedTotal / total) * 100) : 0;
                this.completedTotal = completedTotal;
                this.lessonTotal = total;
                this.bar = this.buildBar();
            },

            // Fixed-width elements (tooltip, ribbons, trophy) are naturally
            // centered/anchored off a node's percentage position, which can
            // push them past either edge on a narrow phone — clamp to keep
            // them fully on screen without moving anything else on the map.
            edgeClamp(centeredOnXPercent, elementWidth) {
                const centerPx = (centeredOnXPercent / 100) * this.trackWidth;
                const ideal = centerPx - (elementWidth / 2);
                const maxLeft = this.trackWidth - elementWidth - 8;
                return Math.max(8, Math.min(ideal, maxLeft));
            },
            // Small "you" avatar beside the current circle, on whichever side has room.
            markerLeft(node) {
                const nodeXpx = (node.x / 100) * this.trackWidth;
                return node.x > 50 ? nodeXpx - 43 - 26 : nodeXpx + 43 - 4;
            },

            buildBar() {
                @guest
                return null;
                @endguest
                const current = this.nodes.find(n => n.state === 'current');
                if (current) {
                    return { eyebrow: t('You stopped here'), title: current.title, action: t('Resume'), href: noorUrl('/lessons/' + current.id) };
                }
                if (!this.nodes.length) return null;
                const next = this.path.next_path;
                return next
                    ? { eyebrow: t('Journey complete — MashaAllah!'), title: next.title, action: t('Start next journey'), href: noorUrl('/paths/' + next.id) }
                    : { eyebrow: t('Journey complete — MashaAllah!'), title: t('You\'ve finished every journey so far.'), action: t('Home'), href: noorUrl('/') };
            },
            ribbonWidth() {
                return Math.min(250, this.trackWidth - 16);
            },
            ribbonLeft(chapter) {
                const width = this.ribbonWidth();
                const centerPx = (chapter.x / 100) * this.trackWidth;
                const ideal = centerPx - width / 2;
                const maxLeft = this.trackWidth - width - 8;
                return Math.max(8, Math.min(ideal, maxLeft));
            },

            scrollToCurrent() {
                const current = this.nodes.find(n => n.state === 'current');
                if (!current) {
                    // Finished: show the trophy at the top.
                    window.scrollTo({ top: 0, behavior: 'instant' });
                    return;
                }
                // Let the browser centre the real element: it accounts for the header above the map and the screen zoom.
                this.$el.querySelector('[data-current-node]')?.scrollIntoView({ block: 'center', behavior: 'instant' });
            },

            bezier(points) {
                let d = '';
                points.forEach((p, i) => {
                    if (i === 0) { d += `M ${p.x} ${p.y}`; return; }
                    const prev = points[i - 1];
                    const midY = (prev.y + p.y) / 2;
                    d += ` C ${prev.x} ${midY}, ${p.x} ${midY}, ${p.x} ${p.y}`;
                });
                return d;
            },
        };
    }
</script>
@endsection
