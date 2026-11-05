<x-filament-widgets::widget>
    <x-filament::section icon="heroicon-o-pencil-square" :description="$total ? $total.' '.Str::plural('lesson', $total).' still need something.' : 'Every lesson has content, a quiz and its translations.'">
        <x-slot name="heading">Lessons to finish</x-slot>
        <x-slot name="headerEnd">
            <x-filament::button tag="a" :href="$builderUrl" size="sm" icon="heroicon-m-squares-2x2">Open Course Builder</x-filament::button>
        </x-slot>

        @if ($rows->isNotEmpty())
            <ul style="display: flex; flex-direction: column;">
                @foreach ($rows as $row)
                    <li style="display: flex; align-items: center; gap: 12px; padding: 10px 0; border-top: 1px solid rgba(128, 128, 128, .15);">
                        <div style="flex-grow: 1; min-width: 0;">
                            <a href="{{ $editUrl($row['lesson']) }}" style="font-weight: 600;" class="hover:underline">{{ $row['lesson']->getTranslation('title', config('cms.default_locale')) ?: 'Untitled' }}</a>
                            <div style="font-size: 12px; opacity: .65;">
                                {{ $row['lesson']->level?->path?->getTranslation('title', config('cms.default_locale')) }} · {{ $row['lesson']->is_published ? 'Published' : 'Draft' }}
                            </div>
                        </div>
                        <div style="display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 4px; max-width: 60%;">
                            @foreach ($row['health']['issues'] as $issue)
                                <x-filament::badge color="warning" size="sm">{{ $issue }}</x-filament::badge>
                            @endforeach
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
