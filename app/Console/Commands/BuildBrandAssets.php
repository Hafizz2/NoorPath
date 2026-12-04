<?php

namespace App\Console\Commands;

use GdImage;
use Illuminate\Console\Command;
use RuntimeException;

/**
 * Makes every logo file the web app, the admin, emails, the Play listing and
 * the phone app use, from two transparent sources in resources/brand:
 *
 *  - rihla-mark.png      the "R" (ivory letter, gold road, footprints)
 *  - rihla-wordmark.png  رحلة · ሪሕላ · RIHLA in deep teal and gold
 *
 * (Both were cut from rihla-lockup.png, the full logo.) The R always sits on
 * its deep-teal tile, so it looks the same on light pages and in dark mode.
 *
 *  - images/brand/rihla-logo(.png|.webp)         the R on its rounded teal tile
 *  - images/brand/rihla-wordmark(-light).webp    the wordmark, for light / dark backgrounds
 *  - images/icons/*                              installed-app icons (Android, iPhone)
 *  - favicon.ico, images/brand/favicon-*         browser tabs (app and admin)
 *  - images/brand/rihla-logo-email.png           email header
 *  - images/brand/play-feature-graphic.png       Google Play listing banner
 *  - docs/play-store/graphics/app-icon-512.png   Google Play icon
 *  - mobile/assets/*                             the phone app's icon, adaptive icon, splash, notification icon
 *
 * Swap a source and run `php artisan rihla:brand` to update them all.
 */
class BuildBrandAssets extends Command
{
    protected $signature = 'rihla:brand';

    protected $description = 'Make the app icons, favicons and logo files from the brand logo';

    public const TEAL = [9, 61, 63];        // #093D3F deep teal (primary)

    public const TEAL_2 = [19, 80, 81];     // #135051 secondary teal (gradients)

    public const GOLD = [212, 168, 94];     // #D4A85E warm gold (accent)

    public const IVORY = [250, 248, 245];   // #FAF8F5 soft ivory

    public function handle(): int
    {
        $mark = $this->load(resource_path('brand/rihla-mark.png'));
        $word = $this->load(resource_path('brand/rihla-wordmark.png'));
        $brand = public_path('images/brand');
        $icons = public_path('images/icons');
        $mobile = base_path('mobile/assets');
        @mkdir($brand, 0775, true);
        @mkdir($icons, 0775, true);

        // The R on its rounded teal tile, for use anywhere. The PNG is the full-quality master.
        $this->save($this->tile($mark, 1024, .7, radius: 230), "$brand/rihla-logo.png");
        $this->save($this->tile($mark, 480, .7, radius: 108), "$brand/rihla-logo.webp");
        $this->save($this->tile($mark, 240, .7, radius: 54), "$brand/rihla-logo-email.png");

        // The wordmark as drawn (teal) and a light version (ivory) for dark backgrounds.
        $this->save($this->fit($word, 900), "$brand/rihla-wordmark.webp");
        $this->save($this->fit($this->recolor($word, self::TEAL, self::IVORY), 900), "$brand/rihla-wordmark-light.webp");
        // The whole logo (R tile + wordmark), as the apps show it: teal words, and ivory for dark mode / teal panels.
        $this->save($this->lockup($mark, $word, 300), "$brand/rihla-lockup.webp");
        $this->save($this->lockup($mark, $this->recolor($word, self::TEAL, self::IVORY), 300), "$brand/rihla-lockup-light.webp");
        // The R alone (no tile), for watermarks on teal panels.
        $this->save($this->fit($mark, 400), "$brand/rihla-r.webp");

        // Installed-app icons: full teal squares (the phone rounds them itself). The maskable
        // one keeps the R inside Android's safe circle.
        $this->save($this->tile($mark, 512, .66), "$icons/icon-512.png");
        $this->save($this->tile($mark, 192, .66), "$icons/icon-192.png");
        $this->save($this->tile($mark, 512, .5), "$icons/maskable-512.png");
        $this->save($this->tile($mark, 180, .62), "$icons/apple-touch-icon.png");

        // Browser tabs: a rounded tile, so it shows on light and dark tab bars.
        $favicons = [];
        foreach ([16, 32, 48, 64] as $size) {
            $favicons[$size] = $this->tile($mark, $size, .76, radius: (int) round($size * .22));
            $this->save($favicons[$size], "$brand/favicon-$size.png");
        }
        $this->writeIco([$favicons[16], $favicons[32], $favicons[48]], public_path('favicon.ico'));

        // Google Play: feature graphic (1024 × 500) and the 512 icon.
        $this->save($this->banner($mark, $word, 1024, 500), "$brand/play-feature-graphic.png");
        if (is_dir(base_path('docs/play-store/graphics'))) {
            $this->save($this->tile($mark, 512, .62), base_path('docs/play-store/graphics/app-icon-512.png'));
        }

        // The phone app (Expo): icon, Android adaptive foreground (on #093D3F, app.config.ts),
        // splash, the small logo, and the white-only notification icon Android asks for.
        if (is_dir($mobile)) {
            $this->save($this->tile($mark, 1024, .62), "$mobile/icon.png");
            $this->save($this->onTransparent($mark, 1024, .46), "$mobile/adaptive-icon.png");
            $this->save($this->tile($mark, 512, .7, radius: 115), "$mobile/splash-icon.png");
            $this->save($this->tile($mark, 256, .7, radius: 58), "$mobile/logo.png");
            $this->save($this->onTransparent($this->recolor($mark, null, [255, 255, 255]), 96, .78), "$mobile/notification-icon.png");
            $this->save($this->fit($this->recolor($word, self::TEAL, self::IVORY), 600), "$mobile/wordmark-light.png");
            $this->save($this->fit($word, 600), "$mobile/wordmark.png");
            $this->save($this->fit($mark, 400), "$mobile/mark.png");
            $this->save($this->lockup($mark, $word, 240), "$mobile/lockup.png");
            $this->save($this->lockup($mark, $this->recolor($word, self::TEAL, self::IVORY), 240), "$mobile/lockup-light.png");
        }

        $this->info('Brand files written.');

        return self::SUCCESS;
    }

    private function load(string $path): GdImage
    {
        $image = is_file($path) ? @imagecreatefromstring((string) file_get_contents($path)) : false;
        if (! $image instanceof GdImage) {
            throw new RuntimeException("Can't read {$path}");
        }
        imagepalettetotruecolor($image);
        imagealphablending($image, false);
        imagesavealpha($image, true);

        return $image;
    }

    /** The R centred on a teal square (lighter top-left to deeper bottom-right), optionally with rounded corners. */
    private function tile(GdImage $mark, int $size, float $fill, int $radius = 0): GdImage
    {
        $out = $this->canvas($size, $size);

        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $size; $x++) {
                $t = ($x + $y) / max(1, 2 * ($size - 1));
                $rgb = array_map(fn ($a, $b) => (int) round($a + ($b - $a) * $t), self::TEAL_2, self::TEAL);
                $alpha = $radius > 0 ? $this->cornerAlpha($x, $y, $size, $radius) : 0;
                imagesetpixel($out, $x, $y, imagecolorallocatealpha($out, ...[...$rgb, $alpha]));
            }
        }

        $this->place($out, $mark, $size, $size, $fill);

        return $out;
    }

    private function onTransparent(GdImage $image, int $size, float $fill): GdImage
    {
        $out = $this->canvas($size, $size);
        $this->place($out, $image, $size, $size, $fill);

        return $out;
    }

    /** Scaled to $width, keeping the transparency. */
    private function fit(GdImage $image, int $width): GdImage
    {
        return $this->resample($image, $width, (int) round(imagesy($image) * $width / imagesx($image)));
    }

    /** Pixels of colour $from (or every pixel when null) become $to, keeping their transparency. */
    private function recolor(GdImage $image, ?array $from, array $to): GdImage
    {
        $w = imagesx($image);
        $h = imagesy($image);
        $out = $this->canvas($w, $h);

        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $c = imagecolorat($image, $x, $y);
                $a = ($c >> 24) & 0x7F;
                if ($a === 127) {
                    continue;
                }
                $rgb = [($c >> 16) & 255, ($c >> 8) & 255, $c & 255];
                $match = $from === null || abs($rgb[0] - $from[0]) + abs($rgb[1] - $from[1]) + abs($rgb[2] - $from[2]) < 60;
                imagesetpixel($out, $x, $y, imagecolorallocatealpha($out, ...[...($match ? $to : $rgb), $a]));
            }
        }

        return $out;
    }

    /** 0 inside the rounded square, up to 127 (transparent) outside, smoothed at the edge. */
    private function cornerAlpha(int $x, int $y, int $size, int $radius): int
    {
        $cx = $x < $radius ? $radius : ($x >= $size - $radius ? $size - $radius - 1 : $x);
        $cy = $y < $radius ? $radius : ($y >= $size - $radius ? $size - $radius - 1 : $y);
        $distance = sqrt(($x - $cx) ** 2 + ($y - $cy) ** 2) - $radius + .5;

        return (int) round(127 * max(0, min(1, $distance)));
    }

    /** The R tile and the wordmark side by side, $height tall, on transparent. */
    private function lockup(GdImage $mark, GdImage $word, int $height): GdImage
    {
        $tile = $this->tile($mark, $height, .7, radius: (int) round($height * .225));
        $words = $this->resample($word, (int) round(imagesx($word) * $height * .92 / imagesy($word)), (int) round($height * .92));
        $gap = (int) round($height * .14);
        $out = $this->canvas($height + $gap + imagesx($words), $height);
        imagealphablending($out, true);
        imagecopy($out, $tile, 0, 0, 0, 0, $height, $height);
        imagecopy($out, $words, $height + $gap, (int) round(($height - imagesy($words)) / 2), 0, 0, imagesx($words), imagesy($words));
        imagealphablending($out, false);

        return $out;
    }

    /** Teal banner: the R tile on the left, the light wordmark beside it. */
    private function banner(GdImage $mark, GdImage $word, int $width, int $height): GdImage
    {
        $out = $this->canvas($width, $height);
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $t = min(1, ($x / $width) * .6 + ($y / $height) * .4);
                imagesetpixel($out, $x, $y, imagecolorallocate($out, ...array_map(fn ($a, $b) => (int) round($a + ($b - $a) * $t), self::TEAL_2, self::TEAL)));
            }
        }

        $plate = 260;
        $tile = $this->tile($mark, $plate, .68, radius: 60);
        $light = $this->fit($this->recolor($word, self::TEAL, self::IVORY), 520);
        $gap = 56;
        $left = (int) round(($width - $plate - $gap - imagesx($light)) / 2);

        imagealphablending($out, true);
        imagecopy($out, $tile, $left, (int) round(($height - $plate) / 2), 0, 0, $plate, $plate);
        imagecopy($out, $light, $left + $plate + $gap, (int) round(($height - imagesy($light)) / 2), 0, 0, imagesx($light), imagesy($light));
        imagealphablending($out, false);

        return $out;
    }

    /** Draws the image centred, its longer side $fill of the space, with high-quality resampling. */
    private function place(GdImage $canvas, GdImage $image, int $width, int $height, float $fill): void
    {
        $scale = min($width * $fill / imagesx($image), $height * $fill / imagesy($image));
        $w = max(1, (int) round(imagesx($image) * $scale));
        $h = max(1, (int) round(imagesy($image) * $scale));
        $scaled = $this->resample($image, $w, $h);

        imagealphablending($canvas, true);
        imagecopy($canvas, $scaled, (int) round(($width - $w) / 2), (int) round(($height - $h) / 2), 0, 0, $w, $h);
        imagealphablending($canvas, false);
    }

    private function resample(GdImage $image, int $width, int $height): GdImage
    {
        // Big reductions in steps stay sharper than one jump.
        if (imagesx($image) > $width * 3) {
            $image = $this->resample($image, $width * 2, $height * 2);
        }

        $out = $this->canvas($width, $height);
        imagecopyresampled($out, $image, 0, 0, 0, 0, $width, $height, imagesx($image), imagesy($image));

        return $out;
    }

    private function canvas(int $width, int $height): GdImage
    {
        $image = imagecreatetruecolor($width, $height);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));

        return $image;
    }

    private function save(GdImage $image, string $path): void
    {
        imagesavealpha($image, true);
        str_ends_with($path, '.webp') ? imagewebp($image, $path, 92) : imagepng($image, $path, 9);
        $this->line('  '.str_replace(base_path().DIRECTORY_SEPARATOR, '', $path).'  '.imagesx($image).'×'.imagesy($image));
    }

    /** A .ico holding PNG images (supported by every current browser). */
    private function writeIco(array $images, string $path): void
    {
        $pngs = array_map(function (GdImage $image) {
            ob_start();
            imagepng($image, null, 9);

            return ob_get_clean();
        }, $images);

        $ico = pack('vvv', 0, 1, count($pngs));
        $offset = 6 + 16 * count($pngs);
        foreach ($images as $i => $image) {
            $size = imagesx($image);
            $ico .= pack('CCCCvvVV', $size, $size, 0, 0, 1, 32, strlen($pngs[$i]), $offset);
            $offset += strlen($pngs[$i]);
        }

        file_put_contents($path, $ico.implode('', $pngs));
        $this->line('  public/favicon.ico  16, 32, 48');
    }
}
