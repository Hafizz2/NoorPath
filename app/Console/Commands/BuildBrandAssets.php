<?php

namespace App\Console\Commands;

use GdImage;
use Illuminate\Console\Command;
use RuntimeException;

/**
 * Makes every logo file the app uses from one source image
 * (resources/brand/rihla-logo.png: the logo on white). The logo itself is
 * never recoloured. Wherever it appears it sits on its own white
 * background — a rounded plate in the app, a white tile as an icon — so it
 * looks the same on the navy headers, on light pages and in dark mode.
 *
 *  - images/brand/rihla-logo(.png|.webp)   the logo on a white rounded plate
 *  - images/icons/*                         app icons (Android, iPhone, install splash)
 *  - favicon.ico, images/brand/favicon-*    browser tabs (app and admin)
 *  - images/brand/rihla-logo-email.png      email header
 *  - images/brand/play-feature-graphic.png  Google Play listing banner
 *
 * Swap the source and run `php artisan rihla:brand` to update them all.
 */
class BuildBrandAssets extends Command
{
    protected $signature = 'rihla:brand {--source= : Logo image (default resources/brand/rihla-logo.png)}';

    protected $description = 'Make the app icons, favicons and logo files from the brand logo';

    private const WHITE = [255, 255, 255]; // the logo's own background

    private const NAVY = [19, 41, 75];     // --np-hero

    public function handle(): int
    {
        $source = $this->option('source') ?: resource_path('brand/rihla-logo.png');
        if (! is_file($source)) {
            $this->error("No logo at {$source}");

            return self::FAILURE;
        }

        $logo = $this->trim($this->load($source));
        $brand = public_path('images/brand');
        $icons = public_path('images/icons');
        @mkdir($brand, 0775, true);
        @mkdir($icons, 0775, true);

        // The logo on its white rounded plate, for use anywhere in the app. The PNG is the full-quality master.
        $master = max(imagesx($logo), imagesy($logo));
        $this->save($this->tile($logo, $master, .88, radius: (int) round($master * .2)), "$brand/rihla-logo.png");
        $this->save($this->tile($logo, 480, .88, radius: 96), "$brand/rihla-logo.webp");
        $this->save($this->tile($logo, 240, .9), "$brand/rihla-logo-email.png");

        // App icons: white, like the logo. The maskable one keeps the logo inside
        // Android's safe circle (phones crop it to their own shape).
        $this->save($this->tile($logo, 512, .86), "$icons/icon-512.png");
        $this->save($this->tile($logo, 192, .88), "$icons/icon-192.png");
        $this->save($this->tile($logo, 512, .66), "$icons/maskable-512.png");
        $this->save($this->tile($logo, 180, .84), "$icons/apple-touch-icon.png");

        // Browser tabs: a rounded white tile, so the logo shows on dark tab bars too.
        $favicons = [];
        foreach ([16, 32, 48, 64] as $size) {
            $favicons[$size] = $this->tile($logo, $size, .96, radius: (int) round($size * .22));
            $this->save($favicons[$size], "$brand/favicon-$size.png");
        }
        $this->writeIco([$favicons[16], $favicons[32], $favicons[48]], public_path('favicon.ico'));

        // Google Play feature graphic (1024 × 500): the logo's white plate on navy.
        $this->save($this->banner($logo, 1024, 500), "$brand/play-feature-graphic.png");

        $this->info('Brand files written to public/images/brand, public/images/icons and public/favicon.ico.');

        return self::SUCCESS;
    }

    private function load(string $path): GdImage
    {
        $image = @imagecreatefromstring((string) file_get_contents($path));
        if (! $image instanceof GdImage) {
            throw new RuntimeException("Can't read {$path}");
        }
        imagepalettetotruecolor($image);

        return $image;
    }

    /** Crops away the empty white (or transparent) margin around the logo. */
    private function trim(GdImage $image): GdImage
    {
        $w = imagesx($image);
        $h = imagesy($image);
        [$minX, $minY, $maxX, $maxY] = [$w, $h, 0, 0];

        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $c = imagecolorat($image, $x, $y);
                $transparent = (($c >> 24) & 0x7F) > 110;
                $white = (($c >> 16) & 255) > 240 && (($c >> 8) & 255) > 240 && ($c & 255) > 240;
                if (! $transparent && ! $white) {
                    $minX = min($minX, $x);
                    $maxX = max($maxX, $x);
                    $minY = min($minY, $y);
                    $maxY = max($maxY, $y);
                }
            }
        }

        return imagecrop($image, ['x' => $minX, 'y' => $minY, 'width' => $maxX - $minX + 1, 'height' => $maxY - $minY + 1]);
    }

    /** The logo centred on a white square ($fill of its size), optionally with rounded (transparent) corners. */
    private function tile(GdImage $logo, int $size, float $fill, int $radius = 0): GdImage
    {
        $out = $this->canvas($size, $size);

        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $size; $x++) {
                $alpha = $radius > 0 ? $this->cornerAlpha($x, $y, $size, $radius) : 0;
                imagesetpixel($out, $x, $y, imagecolorallocatealpha($out, ...[...self::WHITE, $alpha]));
            }
        }

        $this->place($out, $logo, $size, $size, $fill);

        if ($radius > 0) {
            $this->roundCorners($out, $radius); // the logo never reaches the corners, but keep them clean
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

    private function roundCorners(GdImage $image, int $radius): void
    {
        $size = imagesx($image);
        foreach ([[0, 0], [$size - $radius, 0], [0, $size - $radius], [$size - $radius, $size - $radius]] as [$ox, $oy]) {
            for ($y = $oy; $y < $oy + $radius; $y++) {
                for ($x = $ox; $x < $ox + $radius; $x++) {
                    $alpha = $this->cornerAlpha($x, $y, $size, $radius);
                    if ($alpha > 0) {
                        $c = imagecolorat($image, $x, $y);
                        imagesetpixel($image, $x, $y, imagecolorallocatealpha($image, ($c >> 16) & 255, ($c >> 8) & 255, $c & 255, max($alpha, ($c >> 24) & 0x7F)));
                    }
                }
            }
        }
    }

    private function banner(GdImage $logo, int $width, int $height): GdImage
    {
        $out = $this->canvas($width, $height);
        imagefilledrectangle($out, 0, 0, $width, $height, imagecolorallocate($out, ...self::NAVY));

        $plate = (int) round($height * .82);
        $tile = $this->tile($logo, $plate, .88, radius: (int) round($plate * .2));
        imagealphablending($out, true);
        imagecopy($out, $tile, (int) round(($width - $plate) / 2), (int) round(($height - $plate) / 2), 0, 0, $plate, $plate);
        imagealphablending($out, false);

        return $out;
    }

    /** Draws the logo centred, scaled to $fill of the space, with high-quality resampling. */
    private function place(GdImage $canvas, GdImage $logo, int $width, int $height, float $fill): void
    {
        $scale = min($width * $fill / imagesx($logo), $height * $fill / imagesy($logo));
        $w = max(1, (int) round(imagesx($logo) * $scale));
        $h = max(1, (int) round(imagesy($logo) * $scale));
        $scaled = $this->resample($logo, $w, $h);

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
        $this->line('  '.str_replace(public_path().DIRECTORY_SEPARATOR, 'public/', $path).'  '.imagesx($image).'×'.imagesy($image));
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
