<?php

namespace App\Support;

use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

/**
 * Shrinks uploaded recordings and videos with ffmpeg (config cms.ffmpeg) so
 * they stream on slow mobile data and fit on the phone for offline use:
 *
 *  - audio → AAC in .m4a, 96 kbit/s (clear for Qur'an recitation; a
 *    5-minute recording is about 3.5 MB)
 *  - video → H.264 .mp4, at most 720p, "fast start" so it plays while it
 *    loads, plus a WebP thumbnail taken from the first second
 *
 * Every method returns null when ffmpeg isn't available or fails, and the
 * caller keeps the original file.
 */
class MediaOptimizer
{
    public const POSTER_WIDTH = 1200;

    public static function available(): bool
    {
        return once(fn () => rescue(fn () => Process::timeout(10)->run([config('cms.ffmpeg'), '-version'])->successful(), false, false));
    }

    /** @return string|null path of the compressed .m4a (a temp file the caller stores) */
    public static function audio(string $source): ?string
    {
        return self::run($source, 'm4a', ['-vn', '-c:a', 'aac', '-b:a', '96k', '-movflags', '+faststart']);
    }

    /** @return string|null path of the compressed .mp4 */
    public static function video(string $source): ?string
    {
        return self::run($source, 'mp4', [
            // At most 1280 wide (or tall, for portrait phone videos); even sizes for H.264.
            '-vf', "scale='if(gt(iw,ih),min(1280,iw),-2)':'if(gt(iw,ih),-2,min(1280,ih))'",
            '-c:v', 'libx264', '-preset', 'veryfast', '-crf', '28', '-pix_fmt', 'yuv420p',
            '-c:a', 'aac', '-b:a', '96k',
            '-movflags', '+faststart',
        ]);
    }

    /** @return string|null WebP bytes of a frame near the start of the video */
    public static function poster(string $video): ?string
    {
        $frame = self::run($video, 'jpg', ['-ss', '1', '-frames:v', '1', '-q:v', '3']);

        if ($frame === null) {
            return null;
        }

        $webp = ImageOptimizer::toWebp($frame, self::POSTER_WIDTH);
        @unlink($frame);

        return $webp;
    }

    /** Where an uploaded video's automatic thumbnail is kept (beside it, as .webp). */
    public static function posterPath(string $videoPath): string
    {
        return preg_replace('/\.[^.\/]+$/', '', $videoPath).'.webp';
    }

    public static function hasAutoPoster(string $videoPath): bool
    {
        return Storage::disk('public')->exists(self::posterPath($videoPath));
    }

    private static function run(string $source, string $extension, array $options): ?string
    {
        if (! self::available()) {
            return null;
        }

        $base = tempnam(sys_get_temp_dir(), 'rihla');
        @unlink($base);
        $target = $base.'.'.$extension;

        $result = Process::timeout(600)->run([config('cms.ffmpeg'), '-y', '-hide_banner', '-loglevel', 'error', '-i', $source, ...$options, $target]);

        if (! $result->successful() || ! is_file($target) || filesize($target) === 0) {
            @unlink($target);

            return null;
        }

        return $target;
    }
}
