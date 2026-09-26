<?php

namespace App\Support;

use Illuminate\Support\Facades\File;

/**
 * The app's languages, read from lang/{code}.json. Each file names itself
 * with an "@language" line (e.g. "አማርኛ"), shown in the language picker.
 */
class Languages
{
    /** @return array<string, string> code => name in that language */
    public static function all(): array
    {
        return collect(config('cms.locales'))
            ->mapWithKeys(fn (string $code) => [$code => self::name($code)])
            ->all();
    }

    public static function name(string $code): string
    {
        $line = __('@language', [], $code);

        return $line === '@language' ? strtoupper($code) : $line;
    }

    /** Every UI line for $locale, for the page's JavaScript t() helper. */
    public static function lines(string $locale): array
    {
        $path = lang_path($locale.'.json');

        return File::exists($path) ? (json_decode(File::get($path), true) ?? []) : [];
    }

    /**
     * JSON for an Alpine attribute (x-data="…"), HTML-escaped so its quotes
     * can't end the attribute; the browser decodes it before Alpine reads it.
     * Amharic stays as real letters (compact), not \u escapes.
     */
    public static function alpineJson(mixed $value): string
    {
        return e(json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
    }
}
