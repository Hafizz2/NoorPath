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

    // Must new learners confirm their email before using the app? Off: they can learn
    // straight away and see a "confirm your email" reminder. Only turn on once the
    // server can send email (MAIL_* in .env) — otherwise nobody new gets in.
    'require_verified_email' => (bool) env('REQUIRE_VERIFIED_EMAIL', false),

    // Learners' calendar day: when streaks, daily tasks and reminders roll over.
    'timezone' => env('LEARNER_TIMEZONE', 'Africa/Addis_Ababa'),

    // "Today's reminder" on the home page (AppSupportDailyReminders): one lesson a day,
    // in turn, from these journeys (by their import id). The card shows the lesson's
    // opening paragraph and the note whose label is one of action_labels.
    'daily_reminders' => [
        'paths' => ['path-13-loving-allah', 'path-14-prophet-daily', 'path-11-character'],
        'action_labels' => ['ዛሬ ሞክረው', 'Try it today'],
    ],

    // Replies under community posts. Off: the community is stories only (the product's
    // choice so far); the API refuses replies and the apps hide the reply box.
    'community_replies' => (bool) env('COMMUNITY_REPLIES', false),

    // Where the phone app's offline content packages are kept (App\Support\ContentPackages).
    // Empty: storage/app/content-packages. They are rebuilt by themselves when content changes.
    'content_packages_path' => env('CONTENT_PACKAGES_PATH'),

    /*
    |--------------------------------------------------------------------------
    | Lesson media
    |--------------------------------------------------------------------------
    |
    | Uploaded audio and video are compressed with ffmpeg so they load on slow
    | mobile data (audio → AAC .m4a, video → 720p H.264 .mp4 with a thumbnail).
    | Without ffmpeg on the server, files are stored as uploaded. Sizes in MB,
    | before compression; PHP's upload_max_filesize must allow them too.
    |
    */
    'ffmpeg' => env('FFMPEG_PATH', 'ffmpeg'),
    'max_audio_mb' => (int) env('MAX_AUDIO_MB', 30),
    'max_video_mb' => (int) env('MAX_VIDEO_MB', 50),
    'max_file_mb' => (int) env('MAX_FILE_MB', 20),

    /*
    |--------------------------------------------------------------------------
    | Phone notifications (Web Push)
    |--------------------------------------------------------------------------
    |
    | Daily reminders and gift notices. Make the keys once with
    | `php artisan rihla:vapid` and keep them: changing them signs every
    | learner out of notifications. Without keys, nothing is sent.
    |
    */
    'push' => [
        'public_key' => env('VAPID_PUBLIC_KEY'),
        'private_key' => env('VAPID_PRIVATE_KEY'),
        'subject' => env('VAPID_SUBJECT', 'mailto:'.env('MAIL_FROM_ADDRESS', 'hello@example.com')),
    ],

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
