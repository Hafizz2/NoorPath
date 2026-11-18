<?php

namespace App\Console\Commands;

use App\Models\Page;
use Illuminate\Console\Command;

/**
 *   php artisan rihla:import-pages database/data/legal-pages.json
 *
 * Creates or updates admin pages (Privacy Policy, Terms of Use, …) from a JSON
 * file: {"fill": {"NAME": "value"}, "pages": [{slug, is_published, title: {am, en},
 * content: {am: [blocks], en: [blocks]}}]}. {{NAME}} in the text is replaced by
 * the fill value, {{UPDATED}} by today's date. Pages not in the file are left alone.
 */
class ImportPages extends Command
{
    protected $signature = 'rihla:import-pages {file : JSON file with the pages}';

    protected $description = 'Create or update pages (e.g. privacy, terms) from a JSON file';

    public function handle(): int
    {
        $file = $this->argument('file');
        $data = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;

        if (! is_array($data) || ! is_array($data['pages'] ?? null)) {
            $this->error(is_file($file) ? 'Not valid JSON, or no "pages" list: '.json_last_error_msg() : "File not found: {$file}");

            return self::FAILURE;
        }

        $fill = array_map(fn ($value) => trim((string) $value), $data['fill'] ?? []);
        $empty = array_keys(array_filter($fill, fn ($value) => $value === ''));
        if ($empty) {
            $this->error('Fill in these values in "fill" first: '.implode(', ', $empty));

            return self::FAILURE;
        }

        $fill['UPDATED'] = now()->locale('en')->translatedFormat('j F Y');
        $replace = fn ($value) => is_string($value)
            ? preg_replace_callback('/\{\{([A-Z_]+)\}\}/', fn ($m) => $fill[$m[1]] ?? $m[0], $value)
            : $value;
        $deep = function ($value) use (&$deep, $replace) {
            return is_array($value) ? array_map($deep, $value) : $replace($value);
        };

        foreach ($data['pages'] as $page) {
            $page = $deep($page);
            $json = json_encode($page, JSON_UNESCAPED_UNICODE);
            if (preg_match_all('/\{\{([A-Z_]+)\}\}/', $json, $left)) {
                $this->error("Page \"{$page['slug']}\" uses values missing from \"fill\": ".implode(', ', array_unique($left[1])));

                return self::FAILURE;
            }

            $model = Page::firstOrNew(['slug' => $page['slug']]);
            $model->setTranslations('title', $page['title']);
            $model->setTranslations('content', $page['content']);
            $model->is_published = (bool) ($page['is_published'] ?? true);
            $model->save(); // also refreshes the app's offline content package

            $this->info(($model->wasRecentlyCreated ? 'Created' : 'Updated')." page \"{$model->slug}\"");
        }

        $site = rtrim(config('app.url'), '/');
        $this->line("Check: {$site}/privacy  ·  {$site}/legal/terms  ·  {$site}/account/delete");

        return self::SUCCESS;
    }
}
