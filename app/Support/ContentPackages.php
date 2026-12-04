<?php

namespace App\Support;

use App\Http\Resources\AnnouncementResource;
use App\Http\Resources\BadgeResource;
use App\Http\Resources\ChecklistItemResource;
use App\Http\Resources\GuideDetailResource;
use App\Http\Resources\LessonDetailResource;
use App\Http\Resources\PathResource;
use App\Models\Announcement;
use App\Models\Badge;
use App\Models\ChecklistItem;
use App\Models\City;
use App\Models\Guide;
use App\Models\Lesson;
use App\Models\Level;
use App\Models\Page;
use App\Models\Path;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\SearchSynonym;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * The lessons and everything else the phone app keeps on the device, cut
 * into downloadable packages: one per journey (path-{id}), a "core" package
 * (guides, daily tasks, badges, cities, pages, announcements) and a "search"
 * package (the search index). Each package lists the pictures, recordings and videos it uses,
 * with their size and MD5, so the phone can download and check them.
 *
 * Packages are built once per content version and language and kept as JSON
 * files in storage/app/content-packages; any change to content (admin saves)
 * starts a new version (flush()), and the phone downloads only the packages
 * whose checksum changed.
 */
class ContentPackages
{
    /** Bump when the shape of a package changes, so phones download everything again. */
    public const FORMAT = 1;

    /** Models whose changes start a new content version. */
    public const SOURCES = [Path::class, Level::class, Lesson::class, Quiz::class, Question::class, Guide::class,
        ChecklistItem::class, Badge::class, Page::class, City::class, Announcement::class, SearchSynonym::class, Setting::class];

    public const MEDIA_KINDS = [
        'image' => ['png', 'jpg', 'jpeg', 'webp', 'gif', 'svg'],
        'audio' => ['mp3', 'm4a', 'aac', 'ogg', 'oga', 'wav'],
        'video' => ['mp4', 'webm', 'mov'],
        'file' => ['pdf'],
    ];

    /** Content changed: the next request builds new packages. */
    public static function flush(): void
    {
        File::ensureDirectoryExists(self::root());
        File::put(self::root().'/version', (string) (self::version() + 1));
    }

    /** Kept in a file next to the packages (not in the cache), so clearing the cache never serves stale packages. */
    public static function version(): int
    {
        $file = self::root().'/version';

        return is_file($file) ? max(1, (int) File::get($file)) : 1;
    }

    /** Where packages are written (config cms.content_packages_path; tests use their own folder). */
    public static function root(): string
    {
        return config('cms.content_packages_path') ?: storage_path('app/content-packages');
    }

    public static function manifest(string $locale): array
    {
        $dir = self::ensureBuilt($locale);

        return json_decode(File::get($dir.'/manifest.json'), true, flags: JSON_THROW_ON_ERROR);
    }

    /** Path to a package's JSON file, or null if there is no such package. */
    public static function packageFile(string $id, string $locale): ?string
    {
        if (! preg_match('/^(core|search|path-\d+)$/', $id)) {
            return null;
        }

        $file = self::ensureBuilt($locale).'/'.$id.'.json';

        return is_file($file) ? $file : null;
    }

    private static function ensureBuilt(string $locale): string
    {
        $version = self::version();
        $dir = self::root().'/'.$locale.'/v'.$version.'-f'.self::FORMAT;

        if (is_file($dir.'/manifest.json')) {
            return $dir;
        }

        return Cache::lock('content-packages-build:'.$locale, 120)->block(60, function () use ($dir, $locale, $version) {
            if (! is_file($dir.'/manifest.json')) {
                self::build($dir, $locale, $version);
            }

            return $dir;
        });
    }

    private static function build(string $dir, string $locale, int $version): void
    {
        $previous = app()->getLocale();
        app()->setLocale($locale);

        try {
            $packages = [
                'core' => ['kind' => 'core', 'title' => __('Guides and daily tasks'), 'order' => 0, 'payload' => self::corePayload()],
                // Its own package: it changes with every lesson edit, the core package rarely.
                'search' => ['kind' => 'search', 'title' => __('Search'), 'order' => 0, 'payload' => ['search_index' => SearchIndex::for($locale)]],
            ];

            $paths = Path::where('is_published', true)->orderBy('order')->orderBy('id')->get();
            foreach ($paths as $i => $path) {
                $packages['path-'.$path->id] = [
                    'kind' => 'path',
                    'title' => $path->getTranslation('title', $locale),
                    'order' => $i + 1,
                    'payload' => self::pathPayload($path),
                ];
            }

            File::ensureDirectoryExists($dir);
            $entries = [];
            $firstUnit = null;

            foreach ($packages as $id => $package) {
                $media = self::media($package['payload'], $id);
                $json = json_encode([
                    'format' => self::FORMAT,
                    'id' => $id,
                    'kind' => $package['kind'],
                    // In the package, not only the manifest: a journey moved in the list changes its
                    // checksum, so phones that installed it before take the new place too.
                    'order' => $package['order'],
                    'locale' => $locale,
                    ...$package['payload'],
                    'media' => array_values($media),
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
                File::put($dir.'/'.$id.'.json', $json);

                $totals = [];
                foreach (array_keys(self::MEDIA_KINDS) as $kind) {
                    $ofKind = array_filter($media, fn ($m) => $m['kind'] === $kind);
                    $totals[$kind] = ['count' => count($ofKind), 'bytes' => array_sum(array_column($ofKind, 'bytes'))];
                }

                $entries[] = [
                    'id' => $id,
                    'kind' => $package['kind'],
                    'title' => $package['title'],
                    'order' => $package['order'],
                    'checksum' => 'sha256:'.hash('sha256', $json),
                    'bytes' => strlen($json),
                    'url' => url('api/v1/content/package/'.$id).'?locale='.$locale,
                    'media' => $totals,
                ];

                // Setup downloads the recordings of the very first unit (level) straight away.
                if ($firstUnit === null && $package['kind'] === 'path' && ($level = $package['payload']['path']['levels'][0] ?? null)) {
                    $firstUnit = ['package' => $id, 'level_id' => $level['id']];
                }
            }

            $manifest = [
                'format' => self::FORMAT,
                'version' => substr(hash('sha256', implode('|', array_column($entries, 'checksum'))), 0, 16),
                'locale' => $locale,
                'generated_at' => now()->toIso8601String(),
                'first_unit' => $firstUnit,
                'packages' => $entries,
            ];
            File::put($dir.'/manifest.json', json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));

            // Older versions of this language are no longer served.
            foreach (File::directories(dirname($dir)) as $old) {
                if (basename($old) !== basename($dir)) {
                    File::deleteDirectory($old);
                }
            }
        } finally {
            app()->setLocale($previous);
        }
    }

    private static function pathPayload(Path $path): array
    {
        $none = fn ($q) => $q->whereRaw('1 = 0'); // the package is the same for everyone: no personal progress

        $path->load([
            'levels' => fn ($q) => $q->where('is_published', true)->orderBy('order')->orderBy('id'),
            'levels.lessons' => fn ($q) => $q->where('is_published', true)->orderBy('order')->orderBy('id'),
            'levels.lessons.quiz',
            'levels.lessons.progress' => $none,
        ]);

        $plain = fn ($resource) => json_decode(json_encode($resource), true, flags: JSON_THROW_ON_ERROR);

        $pathData = $plain(new PathResource($path));
        foreach ($pathData['levels'] as &$level) {
            foreach ($level['lessons'] as &$lesson) {
                unset($lesson['completed'], $lesson['quiz_score_percent']);
            }
        }
        unset($level, $lesson);

        $lessons = [];
        foreach ($path->levels as $level) {
            foreach ($level->lessons as $lesson) {
                $lesson->load(['level.path', 'quiz.questions', 'progress' => $none]);
                $data = $plain(new LessonDetailResource($lesson));
                unset($data['progress']);
                $lessons[] = $data;
            }
        }

        return ['path' => $pathData, 'lessons' => $lessons];
    }

    private static function corePayload(): array
    {
        $plain = fn ($resource) => json_decode(json_encode($resource), true, flags: JSON_THROW_ON_ERROR);

        $items = ChecklistItem::whereNull('user_id')->where('is_active', true)->orderBy('order')->orderBy('id')->with(['lesson', 'guide'])->get();

        return [
            'guides' => $plain(GuideDetailResource::collection(Guide::published()->orderBy('order')->orderBy('id')->get())),
            'guide_categories' => collect(Guide::categories())->map(fn (string $label, string $key) => ['key' => $key, 'label' => $label])->values()->all(),
            'checklist_items' => collect($plain(ChecklistItemResource::collection($items)))->map(function ($item) {
                unset($item['completed_today']);

                return $item;
            })->all(),
            'badges' => $plain(BadgeResource::collection(Badge::orderBy('id')->get())),
            // Switches the app needs offline.
            'features' => ['community_replies' => (bool) config('cms.community_replies')],
            // Help & support contacts (admin: Settings → Help & support).
            'support' => Setting::support(),
            'cities' => collect(City::options())->map(fn ($name, $id) => ['id' => $id, 'name' => $name])->values()->all(),
            'pages' => Page::where('is_published', true)->get()->map(fn (Page $page) => [
                'slug' => $page->slug,
                'title' => $page->getTranslation('title', app()->getLocale()),
                'content' => ArticleContent::forApi($page->getTranslation('content', app()->getLocale())),
            ])->values()->all(),
            // "Today's reminder": the whole rotation; the app picks the day (DailyReminders::indexFor).
            'daily_reminders' => DailyReminders::all(),
            'announcements' => $plain(AnnouncementResource::collection(Announcement::published()->orderByDesc('published_at')->take(20)->get())),
        ];
    }

    /**
     * Every uploaded or bundled file a package refers to, found by walking
     * its JSON: {ref (as written in the package), url, kind, bytes, md5,
     * level_id}. Files that don't exist on the server are left out.
     */
    private static function media(array $payload, string $packageId): array
    {
        $found = [];
        $walk = function ($value, ?int $levelId) use (&$walk, &$found) {
            if (is_array($value)) {
                foreach ($value as $item) {
                    $walk($item, $levelId);
                }

                return;
            }
            if (! is_string($value) || isset($found[$value]) || ! ($file = self::localFile($value))) {
                return;
            }
            $ext = strtolower(pathinfo(parse_url($value, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION));
            $kind = collect(self::MEDIA_KINDS)->search(fn ($exts) => in_array($ext, $exts, true));
            if ($kind === false) {
                return;
            }
            $found[$value] = [
                'ref' => $value,
                'url' => $file['url'],
                'kind' => $kind,
                'bytes' => filesize($file['path']),
                'md5' => self::md5($file['path']),
                'level_id' => $levelId,
            ];
        };

        if (str_starts_with($packageId, 'path-')) {
            // Lessons first, so each file is credited to the unit (level) that uses it first.
            foreach ($payload['lessons'] as $lesson) {
                $walk($lesson, $lesson['level']['id'] ?? null);
            }
            $walk($payload['path'], null);
        } else {
            $walk($payload, null);
        }

        return $found;
    }

    /** A URL the API hands out → the file on this server and its absolute URL, if it is one of ours. */
    private static function localFile(string $value): ?array
    {
        if (strlen($value) > 500 || ! preg_match('~\.[A-Za-z0-9]{2,5}(\?.*)?$~', $value)) {
            return null;
        }

        $path = parse_url($value, PHP_URL_PATH);
        if (! $path) {
            return null;
        }
        if (str_starts_with($value, 'http') && parse_url($value, PHP_URL_HOST) !== parse_url(url('/'), PHP_URL_HOST)) {
            return null; // another site (e.g. YouTube): not downloadable
        }

        $base = rtrim(parse_url(url('/'), PHP_URL_PATH) ?? '', '/');
        $relative = ltrim($base !== '' && str_starts_with($path, $base.'/') ? substr($path, strlen($base)) : $path, '/');

        if (str_starts_with($relative, 'storage/')) {
            $inner = rawurldecode(substr($relative, strlen('storage/')));
            if (str_contains($inner, '..') || ! Storage::disk('public')->exists($inner)) {
                return null;
            }

            return ['path' => Storage::disk('public')->path($inner), 'url' => url('storage/'.$inner)];
        }

        if (str_starts_with($relative, 'images/')) {
            $inner = rawurldecode($relative);
            if (str_contains($inner, '..') || ! is_file(public_path($inner))) {
                return null;
            }

            return ['path' => public_path($inner), 'url' => url($inner)];
        }

        return null;
    }

    private static function md5(string $file): string
    {
        return Cache::rememberForever('media-md5:'.md5($file.'|'.filemtime($file).'|'.filesize($file)), fn () => md5_file($file));
    }
}
