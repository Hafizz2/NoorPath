<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Finder\Finder;

/**
 * Keeps lang/{locale}.json complete.
 *
 *   php artisan noor:translations            → report every language
 *   php artisan noor:translations om --write → create/extend lang/om.json with
 *                                              the missing lines (in English,
 *                                              ready for a translator)
 */
class CheckTranslations extends Command
{
    protected $signature = 'noor:translations {locale? : e.g. am, om, ti} {--write : Add missing lines to the JSON file}';

    protected $description = 'List UI lines missing from lang/{locale}.json (and optionally add them)';

    /** Framework lines the app shows that are not written as __() in our code. */
    private const EXTRA_KEYS = [
        '@language',
        'validation.required', 'validation.email', 'validation.unique', 'validation.accepted', 'validation.exists',
        'validation.integer', 'validation.in', 'validation.regex', 'validation.url', 'validation.string',
        'validation.max.string', 'validation.min.string', 'validation.max.numeric', 'validation.min.numeric',
        'validation.attributes.name', 'validation.attributes.email', 'validation.attributes.password',
        'validation.attributes.phone', 'validation.attributes.city_id', 'validation.attributes.islam_amount',
        'validation.attributes.islam_unit', 'validation.attributes.shahada_date', 'validation.attributes.terms', 'validation.attributes.title',
        'validation.attributes.body', 'validation.attributes.tag',
        'auth.failed', 'auth.throttle',
    ];

    public function handle(): int
    {
        $keys = $this->usedKeys();
        $locales = $this->argument('locale') ? [$this->argument('locale')] : config('cms.locales');

        foreach ($locales as $locale) {
            $path = lang_path($locale.'.json');
            $lines = File::exists($path) ? (json_decode(File::get($path), true) ?? []) : [];

            // English is the source language: keys are already English text.
            $required = $locale === 'en' ? ['@language'] : $keys;
            $missing = array_values(array_diff($required, array_keys($lines)));

            $this->line(sprintf('<info>%s</info>: %d lines, %d missing', $locale, count($lines), count($missing)));
            foreach (array_slice($missing, 0, $this->option('write') ? 0 : 50) as $key) {
                $this->line('  - '.$key);
            }

            if ($this->option('write') && $missing) {
                foreach ($missing as $key) {
                    $lines[$key] = $key === '@language' ? strtoupper($locale) : __($key, [], 'en');
                }
                ksort($lines, SORT_NATURAL | SORT_FLAG_CASE);
                File::put($path, json_encode($lines, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n");
                $this->line("  wrote {$path} — translate the English values.");
            }
        }

        return self::SUCCESS;
    }

    /** Every translated line in PHP & Blade (double-underscore / @lang) and page scripts (t). */
    private function usedKeys(): array
    {
        $keys = self::EXTRA_KEYS;
        $finder = (new Finder)->files()->in([app_path(), resource_path('views'), base_path('routes')])->name('*.php');

        foreach ($finder as $file) {
            preg_match_all('/(?<![\w$.>:])(?:__|t|@lang)\(\s*(\'(?:[^\'\\\\]|\\\\.)*\'|"(?:[^"\\\\]|\\\\.)*")/', $file->getContents(), $m);
            foreach ($m[1] as $quoted) {
                $keys[] = stripcslashes(substr($quoted, 1, -1));
            }
        }

        foreach (config('cms.guide_categories') as $label) {
            $keys[] = $label;
        }

        // Community post tags are stored in English and shown via t(tag).
        array_push($keys, 'My story', 'Milestone', 'Question');

        return array_values(array_unique(array_filter($keys, fn ($key) => $key !== '')));
    }
}
