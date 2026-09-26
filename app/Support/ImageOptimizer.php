<?php

namespace App\Support;

use GdImage;

/**
 * Shrinks uploaded photos for phones on slow connections: fixes camera
 * rotation, scales down to a maximum width, strips metadata and re-encodes
 * as WebP (typically 5–10× smaller than a phone-camera JPEG).
 */
class ImageOptimizer
{
    public const QUALITY = 80;

    /** Formats GD can re-encode; SVG/GIF are left as they are. */
    public const OPTIMIZABLE = ['image/jpeg', 'image/png', 'image/webp'];

    /**
     * @return string|null WebP bytes, or null when the file can't be optimized
     *                     (unsupported type, unreadable, or GD missing)
     */
    public static function toWebp(string $path, int $maxWidth): ?string
    {
        if (! function_exists('imagewebp') || ! in_array(mime_content_type($path), self::OPTIMIZABLE, true)) {
            return null;
        }

        $image = @imagecreatefromstring((string) file_get_contents($path));
        if (! $image instanceof GdImage) {
            return null;
        }

        $image = self::applyExifOrientation($image, $path);
        $image = self::scaleDown($image, $maxWidth);

        // Keep PNG transparency.
        imagepalettetotruecolor($image);
        imagealphablending($image, false);
        imagesavealpha($image, true);

        ob_start();
        imagewebp($image, null, self::QUALITY);
        $bytes = ob_get_clean();
        imagedestroy($image);

        return $bytes ?: null;
    }

    private static function scaleDown(GdImage $image, int $maxWidth): GdImage
    {
        $width = imagesx($image);
        if ($width <= $maxWidth) {
            return $image;
        }

        $scaled = imagescale($image, $maxWidth, (int) round(imagesy($image) * $maxWidth / $width), IMG_BICUBIC);
        imagedestroy($image);

        return $scaled;
    }

    /** Phone photos are often stored sideways with an EXIF "rotate me" flag. */
    private static function applyExifOrientation(GdImage $image, string $path): GdImage
    {
        if (! function_exists('exif_read_data') || mime_content_type($path) !== 'image/jpeg') {
            return $image;
        }

        $orientation = (int) (@exif_read_data($path)['Orientation'] ?? 1);
        $rotated = match ($orientation) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => null,
        };

        if ($rotated) {
            imagedestroy($image);

            return $rotated;
        }

        return $image;
    }
}
