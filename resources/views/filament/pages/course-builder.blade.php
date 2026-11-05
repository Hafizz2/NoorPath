<x-filament-panels::page>
    <style>
        .cb { --cb-line: rgb(var(--gray-200)); --cb-soft: rgb(var(--gray-50)); --cb-card: #fff; --cb-muted: rgb(var(--gray-500)); --cb-text: rgb(var(--gray-950)); }
        .dark .cb { --cb-line: rgba(255,255,255,.1); --cb-soft: rgba(255,255,255,.03); --cb-card: rgb(var(--gray-900)); --cb-muted: rgb(var(--gray-400)); --cb-text: #fff; }
        .cb { display: flex; flex-direction: column; gap: 20px; color: var(--cb-text); }
        .cb-journeys { display: flex; gap: 8px; overflow-x: auto; padding-bottom: 4px; }
        .cb-journey { flex-shrink: 0; display: flex; align-items: center; gap: 8px; padding: 8px 14px; border-radius: 999px; border: 1px solid var(--cb-line); background: var(--cb-card); font-size: 14px; font-weight: 600; cursor: pointer; color: var(--cb-text); }
        .cb-journey.is-draft { border-style: dashed; color: var(--cb-muted); }
        .cb-journey.is-active { background: rgb(var(--primary-500)); border-color: rgb(var(--primary-500)); color: #fff; }
        .cb-bar { display: flex; flex-wrap: wrap; align-items: center; gap: 10px 18px; padding: 14px 16px; border-radius: 12px; border: 1px solid var(--cb-line); background: var(--cb-card); font-size: 14px; }
        .cb-stat b { font-size: 18px; margin-right: 4px; }
        .cb-bar label { display: flex; align-items: center; gap: 8px; color: var(--cb-muted); cursor: pointer; }
        .cb-levels { display: flex; flex-direction: column; gap: 16px; }
        .cb-level { border-radius: 14px; border: 1px solid var(--cb-line); background: var(--cb-card); overflow: hidden; }
        .cb-level-head { display: flex; align-items: center; gap: 10px; padding: 12px 14px; background: var(--cb-soft); border-bottom: 1px solid var(--cb-line); }
        .cb-eyebrow { font-size: 11px; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; color: rgb(var(--primary-600)); }
        .dark .cb-eyebrow { color: rgb(var(--primary-400)); }
        .cb-level-title { font-size: 16px; font-weight: 700; }
        .cb-grow { flex-grow: 1; min-width: 0; }
        .cb-handle { cursor: grab; color: var(--cb-muted); padding: 4px 2px; font-size: 18px; line-height: 1; user-select: none; touch-action: none; }
        .cb-handle:active { cursor: grabbing; }
        .cb-lessons { list-style: none; margin: 0; padding: 6px; min-height: 52px; display: flex; flex-direction: column; gap: 4px; }
        .cb-lesson { display: flex; align-items: center; gap: 12px; padding: 10px; border-radius: 10px; border: 1px solid transparent; }
        .cb-lesson:hover { background: var(--cb-soft); border-color: var(--cb-line); }
        .cb-num { width: 30px; height: 30px; flex-shrink: 0; border-radius: 50%; display: grid; place-items: center; font-size: 13px; font-weight: 800; background: var(--cb-soft); border: 1px solid var(--cb-line); }
        .cb-num.is-ready { background: rgb(var(--success-500)); border-color: rgb(var(--success-500)); color: #fff; }
        .cb-thumb { width: 56px; height: 40px; flex-shrink: 0; border-radius: 8px; object-fit: cover; background: var(--cb-soft); }
        .cb-title { font-weight: 600; font-size: 15px; display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; color: inherit; }
        .cb-title:hover { text-decoration: underline; }
        .cb-chips { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 5px; }
        .cb-chip { display: inline-flex; align-items: center; gap: 4px; font-size: 12px; font-weight: 600; padding: 2px 8px; border-radius: 999px; background: var(--cb-soft); border: 1px solid var(--cb-line); color: var(--cb-muted); white-space: nowrap; }
        .cb-chip.ok { color: rgb(var(--success-700)); background: rgba(var(--success-500), .1); border-color: rgba(var(--success-500), .25); }
        .cb-chip.warn { color: rgb(var(--warning-700)); background: rgba(var(--warning-500), .12); border-color: rgba(var(--warning-500), .3); }
        .cb-chip.bad { color: rgb(var(--danger-700)); background: rgba(var(--danger-500), .1); border-color: rgba(var(--danger-500), .25); }
        .dark .cb-chip.ok { color: rgb(var(--success-400)); } .dark .cb-chip.warn { color: rgb(var(--warning-400)); } .dark .cb-chip.bad { color: rgb(var(--danger-400)); }
        .cb-actions { display: flex; align-items: center; gap: 2px; flex-shrink: 0; }
        .cb-empty { padding: 14px; text-align: center; color: var(--cb-muted); font-size: 14px; }
        .cb-foot { padding: 4px 14px 12px 14px; }
        .cb-ghost { opacity: .4; background: rgba(var(--primary-500), .12) !important; }
        .cb-blank { padding: 48px 20px; text-align: center; border: 2px dashed var(--cb-line); border-radius: 14px; color: var(--cb-muted); display: flex; flex-direction: column; align-items: center; gap: 12px; }
        @media (max-width: 640px) {
            .cb-lesson { flex-wrap: wrap; }
            .cb-thumb { display: none; }
            .cb-actions { width: 100%; justify-content: flex-end; }
        }
    </style>

    <div class="cb" x-data="{ onlyIssues: false }">
        {{-- Journeys --}}
        <nav class="cb-journeys" aria-label="Journeys">
            @foreach ($paths as $p)
                <button type="button" wire:click="$set('pathId', {{ $p->id }})" wire:key="journey-{{ $p->id }}"
                    @class(['cb-journey', 'is-active' => $p->id === $path?->id, 'is-draft' => ! $p->is_published])
                    title="{{ $p->is_published ? 'Published' : 'Draft — learners can\'t see it yet' }}">
                    {{ $this->titleOf($p) }}
                    @unless ($p->is_published)<span style="font-size: 11px; font-weight: 700;">· Draft</span>@endunless
                </button>
            @endforeach
        </nav>

        @if (! $path)
            <div class="cb-blank">
                <x-filament::icon icon="heroicon-o-squares-2x2" class="h-10 w-10" />
                <p>No journeys yet. Create the first one with “New journey” above.</p>
            </div>
        @else
            {{-- Summary --}}
            <div class="cb-bar">
                <span class="cb-stat"><b>{{ $summary['lessons'] }}</b>lessons</span>
                <span class="cb-stat" style="color: rgb(var(--success-600));"><b>{{ $summary['ready'] }}</b>ready</span>
                @if ($summary['noQuiz'])
                    <span class="cb-stat" style="color: rgb(var(--warning-600));"><b>{{ $summary['noQuiz'] }}</b>without a quiz</span>
                @endif
                <label><input type="checkbox" x-model="onlyIssues" class="fi-checkbox-input rounded border-none bg-white shadow-sm ring-1 ring-gray-950/10 checked:ring-0 dark:bg-white/5 dark:ring-white/20"> Only show lessons that need work</label>
                <span class="cb-grow"></span>
                @unless ($path->is_published)
                    <span class="cb-chip warn">Journey is a draft</span>
                @endunless
                {{ $this->togglePathPublishedAction }}
            </div>

            {{-- Levels and their lessons --}}
            <div class="cb-levels"
                x-init="Sortable.create($el, {
                    handle: '.cb-level-handle', draggable: '.cb-level', animation: 150, ghostClass: 'cb-ghost',
                    onEnd: () => $wire.saveLevelOrder([...$el.querySelectorAll(':scope > .cb-level')].map(l => l.dataset.id)),
                })">
                @forelse ($levels as $levelIndex => $level)
                    <section class="cb-level" data-id="{{ $level->id }}" wire:key="level-{{ $level->id }}">
                        <header class="cb-level-head">
                            <span class="cb-handle cb-level-handle" title="Drag to reorder levels" aria-hidden="true">⠿</span>
                            <div class="cb-grow">
                                <div class="cb-eyebrow">Level {{ $levelIndex + 1 }} · {{ $level->lessons->count() }} {{ Str::plural('lesson', $level->lessons->count()) }}</div>
                                <div class="cb-level-title">
                                    {{ $this->titleOf($level) }}
                                    @unless ($level->is_published)<span class="cb-chip" style="margin-left: 6px;">Draft</span>@endunless
                                </div>
                            </div>
                            {{ ($this->editLevelAction)(['level' => $level->id]) }}
                            {{ ($this->deleteLevelAction)(['level' => $level->id]) }}
                        </header>

                        <ol class="cb-lessons" data-level="{{ $level->id }}" wire:key="lessons-{{ $level->id }}"
                            x-init="Sortable.create($el, {
                                group: 'cb-lessons', handle: '.cb-lesson-handle', draggable: '.cb-lesson', animation: 150, ghostClass: 'cb-ghost',
                                onEnd: (e) => {
                                    const ids = (list) => [...list.querySelectorAll(':scope > .cb-lesson')].map(li => li.dataset.id);
                                    $wire.saveLessonOrder({ [e.from.dataset.level]: ids(e.from), [e.to.dataset.level]: ids(e.to) });
                                },
                            })">
                            @foreach ($level->lessons as $lesson)
                                @php($h = $health[$lesson->id])
                                <li class="cb-lesson" data-id="{{ $lesson->id }}" wire:key="lesson-{{ $lesson->id }}"
                                    x-show="!onlyIssues || {{ $h['ready'] && $h['issues'] === [] ? 'false' : 'true' }}">
                                    <span class="cb-handle cb-lesson-handle" title="Drag to move" aria-hidden="true">⠿</span>
                                    <span @class(['cb-num', 'is-ready' => $h['ready']]) title="{{ $h['ready'] ? 'Ready' : 'Not ready yet' }}">{{ $h['number'] }}</span>
                                    @if ($lesson->cover_image_url)
                                        <img src="{{ $lesson->cover_image_url }}" alt="" class="cb-thumb" loading="lazy">
                                    @endif
                                    <div class="cb-grow">
                                        <a href="{{ \App\Filament\Resources\LessonResource::getUrl('edit', ['record' => $lesson]) }}" class="cb-title">{{ $this->titleOf($lesson) }}</a>
                                        <div class="cb-chips">
                                            @if ($lesson->is_published)
                                                <span class="cb-chip ok">● Live</span>
                                            @else
                                                <span class="cb-chip">○ Draft</span>
                                            @endif

                                            <span @class(['cb-chip', 'bad' => $h['blocks'] === 0])>{{ $h['blocks'] === 0 ? 'No content' : $h['blocks'].' '.Str::plural('block', $h['blocks']) }}</span>

                                            <a href="{{ \App\Filament\Resources\LessonResource::getUrl('edit', ['record' => $lesson, 'activeRelationManager' => 0]) }}"
                                                @class(['cb-chip', 'ok' => $h['questions'] >= \App\Support\LessonHealth::MIN_QUESTIONS, 'warn' => $h['questions'] > 0 && $h['questions'] < \App\Support\LessonHealth::MIN_QUESTIONS, 'bad' => $h['questions'] === 0])>
                                                {{ $h['questions'] === 0 ? 'No quiz' : $h['questions'].' quiz '.Str::plural('question', $h['questions']) }}
                                            </a>

                                            @foreach ($h['languages'] as $code => $done)
                                                <span @class(['cb-chip', 'ok' => $done]) title="{{ \App\Support\Languages::name($code) }}: {{ $done ? 'written' : 'not translated yet' }}">{{ strtoupper($code) }} {{ $done ? '✓' : '–' }}</span>
                                            @endforeach

                                            @if ($h['hints'])
                                                <span class="cb-chip warn">Template text left</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="cb-actions">
                                        <x-filament::button size="sm" tag="a" :href="\App\Filament\Resources\LessonResource::getUrl('edit', ['record' => $lesson])" icon="heroicon-m-pencil-square">Edit</x-filament::button>
                                        <x-filament::icon-button tag="a" :href="route('lessons.show', $lesson)" target="_blank" icon="heroicon-m-arrow-top-right-on-square" color="gray" tooltip="Preview in the app" label="Preview in the app" />
                                        {{ ($this->duplicateLessonAction)(['lesson' => $lesson->id]) }}
                                        {{ ($this->moveLessonAction)(['lesson' => $lesson->id]) }}
                                        {{ ($this->toggleLessonPublishedAction)(['lesson' => $lesson->id]) }}
                                        {{ ($this->deleteLessonAction)(['lesson' => $lesson->id]) }}
                                    </div>
                                </li>
                            @endforeach
                        </ol>
                        @if ($level->lessons->isEmpty())
                            <p class="cb-empty">No lessons yet — add one, or drag one here.</p>
                        @endif
                        <div class="cb-foot">{{ ($this->addLessonAction)(['level' => $level->id]) }}</div>
                    </section>
                @empty
                    <div class="cb-blank">
                        <p>This journey has no levels yet. A level groups a few lessons, like a unit in a textbook.</p>
                    </div>
                @endforelse
            </div>

            <div>{{ $this->addLevelAction }}</div>
        @endif
    </div>
</x-filament-panels::page>
