<?php

namespace App\Support;

use App\Models\Guide;
use App\Models\Lesson;
use App\Models\Path;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Loads curriculum from a content JSON file (database/data/content-seed.json):
 * paths → levels → lessons → quiz questions.
 *
 * Translated fields use a language suffix — title_am, title_en, and later
 * title_om / title_ti — so new languages import without code changes.
 * Lesson content may be our block list or {section_title, body} sections.
 */
class ContentImporter
{
    /** Journey icon/colour for the map, by the path's id in the file. */
    private const LOOK = [
        'foundations' => ['book', 'amber'],
        'faith' => ['moon', 'emerald'],
        'purity' => ['droplet', 'sky'],
        'prayer' => ['building', 'violet'],
        'fasting' => ['sun', 'orange'],
        'zakat' => ['heart', 'teal'],
        'hajj' => ['gem', 'indigo'],
        'business' => ['coin', 'amber'],
        'food' => ['plate', 'rose'],
        'clothing' => ['shirt', 'fuchsia'],
        'family' => ['users', 'rose'],
        'character' => ['sparkle', 'violet'],
        'new-life' => ['sun', 'emerald'],
        'loving-allah' => ['heart', 'rose'],
        'prophet-daily' => ['sparkle', 'amber'],
    ];

    /** @var array<string, int> */
    public array $counts = ['paths' => 0, 'levels' => 0, 'lessons' => 0, 'questions' => 0, 'guides' => 0];

    public static function fromFile(string $path, bool $replaceExisting = true): self
    {
        $data = json_decode((string) file_get_contents($path), true);
        if (! is_array($data) || (! isset($data['paths']) && ! isset($data['guides']))) {
            throw new InvalidArgumentException("{$path} is not a content file (no \"paths\" or \"guides\").");
        }

        // A guides-only file never wipes the journeys.
        if (! isset($data['paths'])) {
            $replaceExisting = false;
            $data['paths'] = [];
        }

        return tap(new self)->import($data, $replaceExisting);
    }

    public function import(array $data, bool $replaceExisting = true): void
    {
        DB::transaction(function () use ($data, $replaceExisting) {
            if ($replaceExisting) {
                // Cascades to levels, lessons, quizzes, questions and lesson progress.
                Path::query()->delete();
            }

            foreach ($data['paths'] as $p) {
                [$icon, $color] = $this->look($p['id']);
                $path = Path::updateOrCreate(['slug' => $p['id']], $this->withoutEmpty([
                    'title' => $this->translations($p, 'title'),
                    'description' => $this->translations($p, 'description'),
                    'icon' => $p['icon'] ?? $icon,
                    'color' => $p['color'] ?? $color,
                    'order' => $p['order'] ?? 0,
                    'is_published' => $p['is_published'] ?? true,
                ]));
                $this->counts['paths']++;

                foreach ($p['levels'] ?? [] as $l) {
                    $level = $path->levels()->updateOrCreate(['slug' => $l['id']], [
                        'title' => $this->translations($l, 'title'),
                        'order' => $l['order'] ?? 0,
                        'is_published' => $l['is_published'] ?? true,
                    ]);
                    $this->counts['levels']++;

                    foreach ($l['lessons'] ?? [] as $x) {
                        $this->importLesson($level->id, $x);
                    }
                }
            }

            foreach ($data['guides'] ?? [] as $g) {
                $this->importGuide($g);
            }
        });
    }

    /** Standalone guides (Guides tab), matched by slug so re-importing updates them. */
    private function importGuide(array $g): void
    {
        if (! array_key_exists($g['category'] ?? '', config('cms.guide_categories'))) {
            throw new InvalidArgumentException("Guide {$g['id']}: unknown category \"".($g['category'] ?? '').'".');
        }

        Guide::updateOrCreate(['slug' => $g['id']], $this->withoutEmpty([
            'category' => $g['category'],
            'title' => $this->translations($g, 'title'),
            'summary' => $this->translations($g, 'summary'),
            'content' => array_map(fn ($content) => $this->blocks($content), $this->translations($g, 'content')),
            'order' => $g['order'] ?? 0,
            'is_featured' => $g['is_featured'] ?? false,
            'is_published' => $g['is_published'] ?? true,
        ]));
        $this->counts['guides']++;
    }

    private function importLesson(int $levelId, array $x): void
    {
        $lesson = Lesson::updateOrCreate(['slug' => $x['id']], $this->withoutEmpty([
            'level_id' => $levelId,
            'title' => $this->translations($x, 'title'),
            'summary' => $this->translations($x, 'summary'),
            'content' => array_map(fn ($content) => $this->blocks($content), $this->translations($x, 'content')),
            'status' => $x['status'] ?? 'complete',
            'node_type' => $x['node_type'] ?? 'lesson',
            'points' => $x['points'] ?? 10,
            'order' => $x['order'] ?? 0,
            'is_published' => $x['is_published'] ?? true,
        ]));
        $this->counts['lessons']++;

        $quiz = $lesson->quiz()->firstOrCreate([], ['pass_percent' => 60]);
        if (isset($x['pass_percent'])) {
            $quiz->update(['pass_percent' => $x['pass_percent']]);
        }
        $quiz->questions()->delete();

        foreach (array_values($x['quiz'] ?? []) as $i => $q) {
            $quiz->questions()->create($this->withoutEmpty([
                'type' => $q['type'] ?? 'choice',
                'question' => $this->translations($q, 'question'),
                'options' => $this->translations($q, 'options'),
                'explanation' => $this->translations($q, 'explanation'),
                'correct_index' => (int) ($q['correct_index'] ?? 0),
                'points' => $q['points'] ?? 5,
                'order' => $i + 1,
            ]) + [
                // True/false has no options, but the column can't be null.
                'options' => ['am' => []],
            ]);
            $this->counts['questions']++;
        }
    }

    /** Leave out empty translated fields instead of storing {"am": null}. */
    private function withoutEmpty(array $attributes): array
    {
        return array_filter($attributes, fn ($value) => $value !== [] && $value !== null);
    }

    /** {field}_{locale} keys → ['am' => …, 'en' => …], skipping empty values. */
    private function translations(array $item, string $field): array
    {
        $out = [];
        foreach ($item as $key => $value) {
            if (preg_match('/^'.preg_quote($field, '/').'_([a-z]{2})$/', $key, $m) && filled($value)) {
                $out[$m[1]] = $value;
            }
        }

        return $out;
    }

    /** Book-style sections [{section_title, body}] → heading + paragraph blocks. */
    private function blocks(mixed $content): array
    {
        if (is_string($content)) {
            return [['type' => 'paragraph', 'text' => $content]];
        }

        $blocks = [];
        foreach ((array) $content as $section) {
            if (isset($section['type'])) {
                $blocks[] = $section; // already in block format

                continue;
            }
            if (filled($section['section_title'] ?? null)) {
                $blocks[] = ['type' => 'heading', 'text' => $section['section_title']];
            }
            foreach (preg_split('/\n\s*\n/', (string) ($section['body'] ?? '')) as $paragraph) {
                if (filled(trim($paragraph))) {
                    $blocks[] = ['type' => 'paragraph', 'text' => trim($paragraph)];
                }
            }
        }

        return ArticleContent::normalize($blocks);
    }

    private function look(string $id): array
    {
        foreach (self::LOOK as $keyword => $look) {
            if (str_contains($id, $keyword) || str_contains($id, str_replace('-', '', $keyword))) {
                return $look;
            }
        }

        return ['book', 'emerald'];
    }
}
