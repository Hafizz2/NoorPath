<?php

/*
 * Only the settings Rihla changes; Livewire's own defaults fill in the rest.
 * Lesson audio and video are bigger than Livewire's 12 MB upload default,
 * and on slow connections an upload can take longer than 5 minutes.
 */
return [
    'temporary_file_upload' => [
        'disk' => null,
        'rules' => ['required', 'file', 'max:'.(max(
            (int) env('MAX_AUDIO_MB', 30),
            (int) env('MAX_VIDEO_MB', 50),
            (int) env('MAX_FILE_MB', 20),
            10,
        ) * 1024)],
        'directory' => null,
        'middleware' => null,
        'preview_mimes' => [
            'png', 'gif', 'bmp', 'svg', 'wav', 'mp4',
            'mov', 'avi', 'wmv', 'mp3', 'm4a',
            'jpg', 'jpeg', 'mpga', 'webp', 'wma',
        ],
        'max_upload_time' => 30,
        'cleanup' => true,
    ],
];
