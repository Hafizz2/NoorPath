@extends('layouts.noor-app')

@section('title', __('Journey').' · Noor Path')

@php $navActive = 'journey'; @endphp

@section('blobs')
    <div class="noor-blob" style="left: -160px; top: 80px; width: 420px; height: 420px; background: radial-gradient(circle at 40% 40%, var(--np-violet), transparent 68%); opacity: 0.6;"></div>
    <div class="noor-blob" style="left: 180px; top: 700px; width: 420px; height: 420px; background: radial-gradient(circle at 40% 40%, var(--np-emerald), transparent 68%); opacity: 0.4;"></div>
    <div class="noor-blob" style="left: -180px; top: 1400px; width: 420px; height: 420px; background: radial-gradient(circle at 40% 40%, var(--np-cyan), transparent 68%); opacity: 0.4;"></div>
@endsection

@section('content')
<div x-data="journeyMap({{ $pathId }})" x-init="load()" style="margin: -20px -20px 0; padding: 16px 16px 0; box-sizing: border-box;">

    <header class="noor-glass" style="position: sticky; top: 16px; height: 64px; box-sizing: border-box; padding: 0 10px 0 8px; border-radius: 24px; display: flex; align-items: center; gap: 10px; z-index: 5; margin-bottom: 20px;">
        <a href="{{ route('home') }}" aria-label="{{ __('Back to home') }}" style="width: 44px; height: 44px; border-radius: 16px; display: flex; align-items: center; justify-content: center; background: rgba(255,255,255,0.1); flex-shrink: 0;">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 5l-7 7 7 7"></path></svg>
        </a>
        <div style="flex-grow: 1; display: flex; flex-direction: column; gap: 5px; min-width: 0;">
            <span style="font-weight: 800; font-size: 16px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" x-text="path ? path.title : ''" :title="path ? path.title : ''"></span>
            <div class="noor-progress-track thin"><div class="noor-progress-fill" :style="'width:' + pathProgressPercent + '%'"></div></div>
        </div>
        <div style="display: flex; align-items: center; gap: 4px; font-weight: 800; font-size: 15px;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#67E8F9" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 3h12l4 6-10 12L2 9z"></path><path d="M2 9h20"></path><path d="M12 21 8 9l4-6 4 6-4 12"></path></svg>
            <span x-text="gemsTotal"></span>
        </div>
    </header>

    <template x-if="loading">
        <div class="space-y-4 animate-pulse">
            <div style="height: 400px; border-radius: 24px; background: rgba(255,255,255,0.06);"></div>
        </div>
    </template>

    <template x-if="!loading && path">
        <div x-cloak :style="'position: relative; height: ' + totalHeight + 'px;'">

            <svg :width="trackWidth" :height="totalHeight" :viewBox="'0 0 ' + trackWidth + ' ' + totalHeight" style="position: absolute; left: 0; top: 0;" aria-hidden="true">
                <defs><linearGradient id="noorTrail" x1="0" y1="1" x2="0" y2="0"><stop offset="0" stop-color="#10B981"></stop><stop offset="1" stop-color="#FFC857"></stop></linearGradient></defs>
                <path :d="roadPath" fill="none" stroke="rgba(0,0,0,0.35)" stroke-width="62" stroke-linecap="round" transform="translate(0 8)"></path>
                <path :d="roadPath" fill="none" stroke="rgba(255,255,255,0.26)" stroke-width="60" stroke-linecap="round"></path>
                <path :d="roadPath" fill="none" stroke="#211A45" stroke-opacity="0.9" stroke-width="50" stroke-linecap="round"></path>
                <path :d="roadPath" fill="none" stroke="rgba(255,255,255,0.08)" stroke-width="50" stroke-linecap="round"></path>
                <path :d="roadPath" fill="none" stroke="rgba(255,255,255,0.35)" stroke-width="5" stroke-linecap="round" stroke-dasharray="1 18"></path>
                <path :d="trailPath" fill="none" stroke="url(#noorTrail)" stroke-width="14" stroke-linecap="round" opacity="0.95"></path>
                <path :d="trailPath" fill="none" stroke="#ffffff" stroke-opacity="0.55" stroke-width="4" stroke-linecap="round" stroke-dasharray="1 16"></path>
            </svg>

            {{-- Trophy at the very top --}}
            <div :style="'position: absolute; left: ' + edgeClamp(trophyX, 100) + 'px; top: ' + trophyY + 'px; width: 100px; height: 100px; border-radius: 32px; transform: rotate(-6deg); display: flex; align-items: center; justify-content: center;'" class="noor-glass">
                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#FFC857" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 4h8v5a4 4 0 0 1-8 0z"></path><path d="M8 6H5a3 3 0 0 0 3 4"></path><path d="M16 6h3a3 3 0 0 1-3 4"></path><path d="M12 13v4"></path><path d="M9 17h6v4H9z"></path></svg>
            </div>
            <span :style="'position: absolute; left: ' + edgeClamp(trophyX, 160) + 'px; top: ' + (trophyY + 108) + 'px; width: 160px; text-align: center; font-size: 13px; font-weight: 700; color: rgba(255,255,255,0.74);'">{{ __('Journey complete') }}</span>

            {{-- Chapter ribbons --}}
            <template x-for="chapter in chapters" :key="chapter.id">
                <div class="noor-glass" :style="'position: absolute; left: ' + ribbonLeft(chapter) + 'px; top: ' + chapter.y + 'px; width: ' + ribbonWidth() + 'px; height: 48px; box-sizing: border-box; padding: 0 16px; border-radius: 999px; display: flex; align-items: center; gap: 10px;'">
                    <span class="noor-display" style="font-size: 13px; letter-spacing: 1px; color: var(--np-gold-soft);" x-text="t('CH :number', { number: chapter.number })"></span>
                    <span style="font-weight: 700; font-size: 15px; flex-grow: 1; min-width: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" x-text="chapter.title" :title="chapter.title"></span>
                    <span style="font-size: 12px; font-weight: 700; color: var(--np-text-muted);" x-text="chapter.completed + ' / ' + chapter.total"></span>
                </div>
            </template>

            {{-- Level nodes --}}
            <template x-for="(node, i) in nodes" :key="node.id">
                <div>
                    {{-- locked / chest / boss --}}
                    <template x-if="node.state === 'locked'">
                        <div :aria-label="t('Level :number', { number: i+1 }) + ', ' + t('locked')" :style="'position: absolute; left: ' + edgeClamp(node.x, 60) + 'px; top: ' + node.y + 'px; width: 60px; height: 60px; border-radius: 50%; box-sizing: border-box; display: flex; align-items: center; justify-content: center; backdrop-filter: blur(14px); background: rgba(255,255,255,0.1); border: 2px solid rgba(255,255,255,0.24); box-shadow: inset 0 2px 0 rgba(255,255,255,0.25), 0 10px 20px rgba(0,0,0,0.35);'">
                            <svg x-show="node.node_type === 'lesson'" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,0.85)" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"></rect><path d="M8 11V7a4 4 0 0 1 8 0v4"></path></svg>
                            <svg x-show="node.node_type === 'chest'" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#FDE68A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="8" width="18" height="13" rx="2"></rect><path d="M3 12h18"></path><path d="M8 8V6a4 4 0 0 1 8 0v2"></path></svg>
                            <svg x-show="node.node_type === 'boss'" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#FDE68A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M13 2 4 14h7l-1 8 9-12h-7z"></path></svg>
                            
                        </div>
                    </template>

                    <template x-if="node.state === 'locked'">
                        <span :style="'position: absolute; left: ' + edgeClamp(node.x, 130) + 'px; top: ' + (node.y + 66) + 'px; width: 130px; text-align: center; font-size: 12px; font-weight: 700; color: rgba(255,255,255,0.74); display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; overflow-wrap: anywhere; line-height: 1.25;'" x-text="node.title" :title="node.title"></span>
                    </template>

                    {{-- completed --}}
                    <template x-if="node.state === 'completed'">
                        <div>
                            <div :style="'position: absolute; left: calc(' + node.x + '% - 40px); top: ' + (node.y - 32) + 'px; width: 80px; display: flex; justify-content: center; align-items: flex-end; gap: 1px; z-index: 2;'">
                                <template x-for="s in [0,1,2]" :key="s">
                                    <svg :width="s === 1 ? 22 : 18" :height="s === 1 ? 22 : 18" viewBox="0 0 24 24" :fill="s < node.stars ? '#FFC857' : 'rgba(255,255,255,0.18)'" :stroke="s < node.stars ? '#B7791F' : 'rgba(255,255,255,0.3)'" stroke-width="1.5" stroke-linejoin="round" aria-hidden="true"><path d="M12 2.5l2.9 6 6.6.9-4.8 4.6 1.2 6.5L12 17.4l-5.9 3.1 1.2-6.5L2.5 9.4l6.6-.9z"></path></svg>
                                </template>
                            </div>
                            <span :style="'position: absolute; left: ' + edgeClamp(node.x, 140) + 'px; top: ' + (node.y + 45) + 'px; width: 140px; text-align: center; font-size: 11.5px; font-weight: 700; color: rgba(255,255,255,0.82); display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; overflow-wrap: anywhere; line-height: 1.25;'" x-text="node.title" :title="node.title"></span>
                            <a :href="noorUrl('/lessons/' + node.id)" :aria-label="t('Level :number', { number: i+1 }) + ', ' + node.title + ', ' + t(':count stars', { count: node.stars })"
                               :style="'position: absolute; left: calc(' + node.x + '% - 32px); top: ' + node.y + 'px; width: 64px; height: 64px; border-radius: 50%; background: radial-gradient(circle at 34% 28%, #D1FAE5 0%, #34D399 28%, #059669 68%, #065F46 100%); box-shadow: 0 6px 0 #064E3B, 0 14px 22px rgba(0,0,0,0.45), inset 0 -6px 10px rgba(6,60,40,0.35); display: flex; align-items: center; justify-content: center; font-size: 26px; color: #fff; text-shadow: 0 2px 0 rgba(4,50,35,0.7);'"
                               class="noor-display" x-text="i+1"></a>
                        </div>
                    </template>

                    {{-- current --}}
                    <template x-if="node.state === 'current'">
                        <div>
                            <div class="noor-pulse-ring" :style="'position: absolute; left: calc(' + node.x + '% - 57px); top: ' + node.y + 'px; width: 114px; height: 114px;'"></div>
                            <a :href="noorUrl('/lessons/' + node.id)" aria-label="{{ __('Current level — start') }}"
                               :style="'position: absolute; left: calc(' + node.x + '% - 43px); top: ' + (node.y + 14) + 'px; width: 86px; height: 86px; border-radius: 50%; background: radial-gradient(circle at 34% 28%, #FFF7D6 0%, #FFD76E 32%, #F5A623 72%, #C97A0A 100%); box-shadow: 0 7px 0 #A8620A, 0 0 40px rgba(255,200,87,0.65), inset 0 -8px 12px rgba(150,80,0,0.3); display: flex; align-items: center; justify-content: center; font-size: 34px; color: #1A1033;'"
                               class="noor-display" x-text="i+1"></a>
                            <div :style="'position: absolute; left: ' + markerLeft(node) + 'px; top: ' + (node.y + 43) + 'px; width: 30px; height: 30px; border-radius: 50%; border: 2px solid #FFC857; box-sizing: border-box; background: radial-gradient(circle at 35% 30%, #D1FAE5, #10B981 60%, #065F46); display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 800; box-shadow: 0 4px 12px rgba(0,0,0,0.4);'" aria-hidden="true" x-text="userInitial"></div>
                        </div>
                    </template>
                </div>
            </template>
        </div>
    </template>
    <template x-if="!loading && path && bar">
        <div x-cloak class="noor-glass" style="position: fixed; left: 16px; right: 16px; bottom: 96px; max-width: 398px; margin: 0 auto; box-sizing: border-box; padding: 10px 10px 10px 14px; border-radius: 22px; display: flex; align-items: center; gap: 12px; z-index: 30; animation: noorFadeInUp 0.3s ease-out;">
            <div style="display: flex; flex-direction: column; gap: 2px; flex-grow: 1; min-width: 0;">
                <span style="font-size: 12px; font-weight: 700; color: var(--np-gold-soft);" x-text="bar.eyebrow"></span>
                <span style="font-weight: 800; font-size: 15px; line-height: 1.25; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" x-text="bar.title"></span>
            </div>
            <a :href="bar.href" class="noor-gold-btn" style="width: auto; height: 44px; padding: 0 16px; border-radius: 14px; flex-shrink: 0; font-size: 14px;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="#1A1033" aria-hidden="true"><path d="M8 5v14l11-7z"></path></svg>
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
            gemsTotal: {{ auth()->check() ? auth()->user()->gems_total : 0 }},
            userInitial: {{ Js::from(auth()->check() ? mb_substr(auth()->user()->name, 0, 1) : 'N') }},
            pathProgressPercent: 0,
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
                    this.build();
                    this.$nextTick(() => this.scrollToCurrent());
                } finally {
                    this.loading = false;
                }
            },

            build() {
                const gap = 130; // vertical space between two lessons within the same chapter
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
                const ys = new Array(total);
                ys[total - 1] = topNodeY;
                for (let i = total - 2; i >= 0; i--) {
                    const stepGap = (flat[i].levelIndex !== flat[i + 1].levelIndex) ? chapterGap : gap;
                    ys[i] = ys[i + 1] + stepGap;
                }

                this.totalHeight = ys[0] + 140 + 80; // + room for the bottom bar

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
                    const isFirstChapter = firstLessonGlobalIndex === 0;
                    const belowY = isFirstChapter ? (startNode.y + chapterGap) : this.nodes[firstLessonGlobalIndex - 1].y;
                    const midY = startNode ? (startNode.y + belowY) / 2 - 24 : topNodeY;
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
                const target = current.y - (window.innerHeight / 2) + 80;
                window.scrollTo({ top: Math.max(0, target), behavior: 'instant' });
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
