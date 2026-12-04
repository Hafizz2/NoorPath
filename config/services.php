<?php

return [

    // Push to the phone app through Expo (Firebase on Android). Only needed with "enhanced push security" on at expo.dev.
    'expo' => ['access_token' => env('EXPO_ACCESS_TOKEN')],

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'google' => [
        // Keep the "Continue with Google" buttons hidden until credentials are set.
        'enabled' => (bool) env('GOOGLE_LOGIN_ENABLED', false),
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI', '/auth/google/callback'),
    ],

    // The Android app (mobile/, Expo). Its package and signing keys are served at
    // /.well-known/assetlinks.json so Android can open rihla links in the app.
    'android' => [
        'package' => env('ANDROID_PACKAGE_NAME'),
        // SHA-256 of the signing key(s), comma separated (Play Console → App integrity).
        'sha256_fingerprints' => array_filter(array_map('trim', explode(',', (string) env('ANDROID_SHA256_FINGERPRINTS', '')))),
        // Where "Download for Android" goes: the Play Store page once published, else the APK file.
        'play_url' => env('ANDROID_PLAY_URL'),
        'apk_url' => env('ANDROID_APK_URL'),
    ],

];
