<?php

namespace App\Filament;

use App\Support\MediaOptimizer;
use Filament\Forms\Components\FileUpload;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Audio, video and document fields for lessons (photos use ImageUpload).
 * Recordings and videos are compressed on save (MediaOptimizer); an
 * uploaded video also gets a thumbnail saved beside it as <name>.webp.
 */
class MediaUpload
{
    public const AUDIO_TYPES = [
        'audio/mpeg', 'audio/mp3', 'audio/mp4', 'audio/x-m4a', 'audio/m4a', 'audio/aac', 'audio/x-aac',
        'audio/ogg', 'audio/opus', 'audio/wav', 'audio/x-wav', 'audio/webm', 'audio/amr', 'audio/3gpp', 'video/mp4',
    ];

    public const VIDEO_TYPES = ['video/mp4', 'video/quicktime', 'video/webm', 'video/3gpp', 'video/x-matroska', 'video/x-m4v'];

    public const DOCUMENT_TYPES = ['application/pdf'];

    public static function audio(string $name, string $directory): FileUpload
    {
        return FileUpload::make($name)
            ->disk('public')
            ->directory($directory)
            ->acceptedFileTypes(self::AUDIO_TYPES)
            ->maxSize(config('cms.max_audio_mb') * 1024)
            ->helperText('MP3, M4A or a voice note, up to '.config('cms.max_audio_mb').' MB. It\'s compressed automatically so it plays on slow data and offline.')
            ->saveUploadedFileUsing(fn (FileUpload $component, TemporaryUploadedFile $file) => self::store($component, $file, 'audio'));
    }

    public static function video(string $name, string $directory): FileUpload
    {
        return FileUpload::make($name)
            ->disk('public')
            ->directory($directory)
            ->acceptedFileTypes(self::VIDEO_TYPES)
            ->maxSize(config('cms.max_video_mb') * 1024)
            ->helperText('A short clip from your phone, up to '.config('cms.max_video_mb').' MB. Saving takes a minute while it\'s made smaller. For long videos, use a YouTube link instead.')
            ->saveUploadedFileUsing(fn (FileUpload $component, TemporaryUploadedFile $file) => self::store($component, $file, 'video'));
    }

    public static function document(string $name, string $directory): FileUpload
    {
        return FileUpload::make($name)
            ->disk('public')
            ->directory($directory)
            ->acceptedFileTypes(self::DOCUMENT_TYPES)
            ->maxSize(config('cms.max_file_mb') * 1024)
            ->helperText('A PDF, up to '.config('cms.max_file_mb').' MB.');
    }

    private static function store(FileUpload $component, TemporaryUploadedFile $file, string $kind): string
    {
        @set_time_limit(600);

        $source = $file->getRealPath();
        $optimized = $kind === 'video' ? MediaOptimizer::video($source) : MediaOptimizer::audio($source);
        $disk = $component->getDisk();
        $base = trim($component->getDirectory().'/'.Str::ulid(), '/');

        if ($optimized === null) {
            // No ffmpeg (or it failed): keep the file as uploaded.
            $path = $base.'.'.strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'bin');
            self::put($disk, $path, $source);
        } else {
            $path = $base.'.'.pathinfo($optimized, PATHINFO_EXTENSION);
            self::put($disk, $path, $optimized);
            @unlink($optimized);
        }

        if ($kind === 'video' && ($poster = MediaOptimizer::poster($disk->path($path)))) {
            $disk->put(MediaOptimizer::posterPath($path), $poster, 'public');
        }

        return $path;
    }

    /** Streams a file to the disk (videos are too big to load into memory). */
    private static function put(Filesystem $disk, string $path, string $file): void
    {
        $stream = fopen($file, 'r');
        $disk->put($path, $stream, 'public');

        if (is_resource($stream)) {
            fclose($stream); // Windows can't delete a file that's still open
        }
    }
}
