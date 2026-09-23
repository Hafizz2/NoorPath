@extends('layouts.noor-immersive')

@section('title', 'Lesson · Noor Path')

@section('blobs')
    <div class="noor-blob" style="left: 170px; top: -120px; width: 360px; height: 360px; background: radial-gradient(circle at 40% 40%, var(--np-cyan), transparent 68%); opacity: 0.45;"></div>
    <div class="noor-blob" style="left: -170px; top: 420px; width: 380px; height: 380px; background: radial-gradient(circle at 40% 40%, var(--np-violet), transparent 68%); opacity: 0.55;"></div>
    <div class="noor-blob" style="left: 180px; top: 700px; width: 360px; height: 360px; background: radial-gradient(circle at 40% 40%, var(--np-emerald), transparent 68%); opacity: 0.4;"></div>
@endsection

@section('content')
<div x-data="lessonPage({{ $lessonId }})" x-init="load()" @scroll.window="onScroll()">

    <template x-if="loading">
        <div style="padding: 90px 22px 0; display: flex; flex-direction: column; gap: 16px;">
            <div style="height: 260px; border-radius: 24px; background: rgba(255,255,255,0.06);" class="animate-pulse"></div>
            <div style="height: 100px; border-radius: 24px; background: rgba(255,255,255,0.06);" class="animate-pulse"></div>
        </div>
    </template>

    <template x-if="!loading && lesson">
        <div x-cloak style="padding: 16px 22px 130px; display: flex; flex-direction: column; gap: 22px;">
            <header class="noor-glass" style="position: sticky; top: 16px; height: 56px; box-sizing: border-box; padding: 0 6px; border-radius: 20px; display: flex; align-items: center; gap: 8px; overflow: hidden; z-index: 30; flex-shrink: 0;">
                <a :href="noorUrl('/paths/' + lesson.level.path.id)" aria-label="Back to the journey" style="width: 44px; height: 44px; border-radius: 15px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 5l-7 7 7 7"></path></svg>
                </a>
                <span style="flex-grow: 1; font-weight: 800; font-size: 15px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" x-text="lesson.title"></span>
                <button type="button" aria-label="Save lesson" style="width: 44px; height: 44px; border-radius: 15px; border: none; background: transparent; color: #fff; display: flex; align-items: center; justify-content: center; cursor: pointer; flex-shrink: 0;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 4h6a3 3 0 0 1 3 3v13a2 2 0 0 0-2-2H4z"></path><path d="M20 4h-6a3 3 0 0 0-3 3v13a2 2 0 0 1 2-2h7z"></path></svg>
                </button>
            </header>

            <div style="display: flex; flex-direction: column; gap: 22px; margin-top: 18px;">
                <article style="display: flex; flex-direction: column; gap: 22px;">
                    <template x-for="(block, bi) in lesson.content" :key="bi">
                        <div>
                            <template x-if="block.type === 'hero'">
                                <div style="position: relative; height: 300px; margin: 0 -22px;">
                                    <img :src="block.image || lesson.cover_image_url" style="width: 100%; height: 300px; object-fit: cover; display: block;">
                                    <div style="position: absolute; inset: 0; background: linear-gradient(180deg, rgba(13,10,31,0.2) 0%, rgba(13,10,31,0.35) 45%, #0D0A1F 100%);"></div>
                                    <div style="position: absolute; left: 22px; right: 22px; bottom: 6px; display: flex; flex-direction: column; gap: 10px;">
                                        <span style="font-size: 12px; font-weight: 800; letter-spacing: 1.2px; text-transform: uppercase; color: var(--np-gold-soft);" x-text="block.eyebrow"></span>
                                        <h1 class="noor-display" style="margin: 0; font-size: 34px; line-height: 1.05; letter-spacing: -0.8px;" x-text="block.title"></h1>
                                        <div style="display: flex; align-items: center; gap: 14px; font-size: 13px; font-weight: 700; color: var(--np-text-muted); flex-wrap: wrap;">
                                            <span x-show="block.read_time" style="display: flex; align-items: center; gap: 5px;"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3 2"></path></svg><span x-text="block.read_time"></span></span>
                                            <span x-show="block.has_video" style="display: flex; align-items: center; gap: 5px;"><svg width="13" height="13" viewBox="0 0 24 24" fill="rgba(255,255,255,0.74)" aria-hidden="true"><path d="M8 5v14l11-7z"></path></svg>Video</span>
                                            <span x-show="block.steps" style="display: flex; align-items: center; gap: 5px;"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3s6 6.5 6 11a6 6 0 0 1-12 0c0-4.5 6-11 6-11z"></path></svg><span x-text="block.steps + ' steps'"></span></span>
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
                                <figure style="margin: 0 -22px; display: flex; flex-direction: column; gap: 10px;" x-data="{ playing: false }">
                                    <div style="position: relative; height: 230px; background: #000;">
                                        <img :src="block.poster" style="width: 100%; height: 230px; object-fit: cover; display: block; opacity: 0.9;">
                                        <div style="position: absolute; inset: 0; background: linear-gradient(180deg, rgba(13,10,31,0.1) 50%, rgba(13,10,31,0.8) 100%);"></div>
                                        <button type="button" @click="playing = !playing" aria-label="Play or pause the video" style="position: absolute; left: 50%; top: 50%; transform: translate(-50%, -58%); width: 72px; height: 72px; border-radius: 50%; border: 1px solid rgba(255,255,255,0.45); background: rgba(255,255,255,0.22); backdrop-filter: blur(14px); display: flex; align-items: center; justify-content: center; cursor: pointer;">
                                            <svg x-show="!playing" width="32" height="32" viewBox="0 0 24 24" fill="#fff" aria-hidden="true"><path d="M8 5v14l11-7z"></path></svg>
                                            <svg x-show="playing" x-cloak width="28" height="28" viewBox="0 0 24 24" fill="#fff" aria-hidden="true"><rect x="6" y="5" width="4" height="14" rx="1"></rect><rect x="14" y="5" width="4" height="14" rx="1"></rect></svg>
                                        </button>
                                        <div style="position: absolute; left: 22px; right: 22px; bottom: 14px; display: flex; align-items: center; gap: 10px; font-size: 12px; font-weight: 700;">
                                            <span x-text="playing ? '0:42' : '0:00'"></span>
                                            <div style="flex-grow: 1; height: 4px; border-radius: 999px; background: rgba(255,255,255,0.25); overflow: hidden;"><div :style="'width:' + (playing ? 16 : 0) + '%; height:100%; background:#FFC857;'"></div></div>
                                            <span x-text="block.duration"></span>
                                        </div>
                                    </div>
                                    <figcaption style="font-size: 13px; line-height: 1.45; color: var(--np-text-muted); margin: 0; padding: 0 22px;" x-text="block.caption"></figcaption>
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
                                </section>
                            </template>

                            <template x-if="block.type === 'divider'">
                                <div style="height: 1px; background: rgba(255,255,255,0.14);"></div>
                            </template>

                            <template x-if="block.type === 'image'">
                                <figure style="margin: 0; display: flex; flex-direction: column; gap: 10px;">
                                    <img :src="block.url" style="width: 100%; height: 200px; object-fit: cover; border-radius: 22px; display: block;">
                                    <figcaption x-show="block.caption" style="font-size: 13px; line-height: 1.45; color: var(--np-text-muted); margin: 0;" x-text="block.caption"></figcaption>
                                </figure>
                            </template>

                            <template x-if="block.type === 'note'">
                                <div style="display: flex; flex-direction: column; gap: 6px; padding: 16px 0; border-top: 1px solid rgba(110,231,183,0.35); border-bottom: 1px solid rgba(110,231,183,0.35);">
                                    <span style="font-size: 12px; font-weight: 800; letter-spacing: 1px; text-transform: uppercase; color: var(--np-emerald-light-2);" x-text="block.label || 'Good to know'"></span>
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
                                        <li><b style="color: #fff;" x-text="item.bold"></b> <span x-text="item.text"></span></li>
                                    </template>
                                </ul>
                            </template>

                            <template x-if="block.type === 'next'">
                                <div style="display: flex; flex-direction: column; gap: 8px; padding-top: 6px;">
                                    <span style="font-size: 12px; font-weight: 800; letter-spacing: 1px; text-transform: uppercase; color: var(--np-text-muted);">Next lesson</span>
                                    <div style="display: flex; align-items: center; gap: 12px; font-size: 20px; font-weight: 800;" class="noor-display">
                                        <span style="flex-grow: 1;" x-text="block.title"></span>
                                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#FDE68A" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 6 6 6-6 6"></path></svg>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </template>
                </article>

                @guest
                <div class="noor-glass" style="border-radius: 18px; padding: 16px; font-size: 14px; color: var(--np-gold-soft);">
                    <a href="{{ route('login') }}" style="font-weight: 800; text-decoration: underline;">Log in</a> to save your progress and take the quiz.
                </div>
                @endguest
            </div>

            @auth
            <template x-if="lesson.quiz && lesson.quiz.questions.length > 0">
                <div class="noor-glass" style="position: fixed; left: 16px; right: 16px; bottom: 18px; max-width: 448px; margin: 0 auto; height: 68px; box-sizing: border-box; padding: 7px; border-radius: 24px; display: flex; z-index: 30;">
                    <a :href="noorUrl('/lessons/' + lesson.id + '/quiz')" class="noor-gold-btn" style="box-shadow: 0 4px 0 #D9962B;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#1A1033" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5L20 7"></path></svg>
                        <span x-text="lesson.progress.quiz_passed ? 'Review the quiz' : 'I\'m ready — take the quiz'"></span>
                    </a>
                </div>
            </template>
            <template x-if="(!lesson.quiz || lesson.quiz.questions.length === 0) && !lesson.progress.completed">
                <div class="noor-glass" style="position: fixed; left: 16px; right: 16px; bottom: 18px; max-width: 448px; margin: 0 auto; height: 68px; box-sizing: border-box; padding: 7px; border-radius: 24px; display: flex; z-index: 30;">
                    <button type="button" @click="markComplete()" :disabled="marking" class="noor-gold-btn" style="box-shadow: 0 4px 0 #D9962B;">
                        <span>Mark as complete</span>
                    </button>
                </div>
            </template>
            @endauth
        </div>
    </template>
</div>
@endsection

@section('scripts')
<script>
    function lessonPage(lessonId) {
        return {
            lesson: null,
            loading: true,
            marking: false,
            readPct: 0,
            async load() {
                try {
                    const res = await apiFetch('/api/v1/lessons/' + lessonId);
                    this.lesson = res.data;
                } finally {
                    this.loading = false;
                }
            },
            onScroll() {
                const max = document.body.scrollHeight - window.innerHeight;
                this.readPct = max > 0 ? Math.min(100, Math.round((window.scrollY / max) * 100)) : 0;
            },
            async markComplete() {
                this.marking = true;
                try {
                    await apiFetch('/api/v1/lessons/' + lessonId + '/complete', { method: 'POST' });
                    this.lesson.progress.completed = true;
                } finally {
                    this.marking = false;
                }
            },
        };
    }
</script>
@endsection
