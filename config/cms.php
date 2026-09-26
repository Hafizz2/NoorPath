<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Languages
    |--------------------------------------------------------------------------
    |
    | Every lang/{code}.json file is a language of the app: its UI text and a
    | language the admin can enter content in. To add Afaan Oromo, add
    | lang/om.json (start from `php artisan noor:translations om --write`)
    | — nothing else to change. The default language is listed first.
    |
    */
    'default_locale' => env('APP_LOCALE', 'am'),

    // Telegram username (without @) for support and password resets.
    'support_telegram' => env('SUPPORT_TELEGRAM', 'hafiz_j3'),

    'locales' => (function () {
        $default = env('APP_LOCALE', 'am');
        $found = array_map(fn ($file) => basename($file, '.json'), glob(base_path('lang/*.json')) ?: []);

        return array_values(array_unique([$default, ...$found]));
    })(),

    /*
    |--------------------------------------------------------------------------
    | Guide categories
    |--------------------------------------------------------------------------
    |
    | Sections of the Guides library (standalone how-to articles). Keys are
    | stored on each guide; values are the labels shown in the app and admin.
    |
    */
    'guide_categories' => [
        'prayer' => 'Prayer',
        'purification' => 'Purification',
        'fasting' => 'Fasting',
        'faith' => 'Faith',
        'quran' => "Qur'an",
        'daily-life' => 'Daily life',
    ],
];
