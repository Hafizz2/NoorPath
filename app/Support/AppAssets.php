<?php

namespace App\Support;

/**
 * The app's shared styles, script and UI text, served as files the phone
 * keeps (instead of ~150 KB repeated inside every page). Each URL carries a
 * version made from its sources, so a change reaches phones straight away
 * and an unchanged file is never downloaded twice.
 */
class AppAssets
{
    /** Asset → the files it is built from. */
    private static function sources(string $asset, ?string $locale = null): array
    {
        return match ($asset) {
            'app.css' => [resource_path('views/assets/app-css.blade.php')],
            'app.js' => [resource_path('views/assets/app-js.blade.php'), app_path('Support/Icons.php')],
            'lang' => [lang_path(basename((string) $locale).'.json')],
        };
    }

    public static function version(string $asset, ?string $locale = null): string
    {
        return once(fn () => substr(md5(implode('|', array_map(
            fn (string $file) => $file.':'.(is_file($file) ? filemtime($file).':'.filesize($file) : 0),
            self::sources($asset, $locale),
        ))), 0, 10));
    }

    public static function url(string $asset, ?string $locale = null): string
    {
        return $asset === 'lang'
            ? route('assets.lang', ['locale' => $locale, 'v' => self::version('lang', $locale)])
            : route('assets.'.str_replace('.', '-', $asset), ['v' => self::version($asset)]);
    }
}
