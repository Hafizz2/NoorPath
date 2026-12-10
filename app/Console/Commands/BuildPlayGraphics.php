<?php

namespace App\Console\Commands;

use GdImage;
use Illuminate\Console\Command;
use RuntimeException;

/**
 * The Google Play listing pictures, in the brand's teal and gold, in Amharic
 * and English: phone screenshots (1080 × 1920) with a headline above a phone
 * showing the app, and the feature graphic (1024 × 500).
 *
 * The app screens are the landing page's screenshots
 * (public/images/landing/en/*.webp); the logo comes from `php artisan
 * rihla:brand` (mobile/assets). Fonts: resources/brand/fonts (SIL Open Font
 * License). Output: docs/play-store/graphics/{am,en}/. Run it again after
 * new landing screenshots or a wording change below.
 *
 * Everything is drawn at twice the size and scaled down, for smooth edges.
 */
class BuildPlayGraphics extends Command
{
    protected $signature = 'rihla:play-graphics';

    protected $description = 'Build the Google Play screenshots and feature graphic (teal/gold) from the landing screenshots';

    private const TEAL = [9, 61, 63];

    private const TEAL_2 = [19, 80, 81];

    private const DEEP = [5, 38, 40];

    private const GOLD = [212, 168, 94];

    private const IVORY = [250, 248, 245];

    /** Drawing scale (everything is built at 2× and scaled down). */
    private const X = 2;

    /** file => [am: [line 1, line 2 (gold), small line], en: [...]] */
    private const SCREENS = [
        'home' => [
            'am' => ['እስልምናን ይማሩ', 'በራስዎ ፍጥነት።', 'ለአዲስ ሙስሊሞች፣ በአማርኛ — ያለ ኢንተርኔትም ይሰራል'],
            'en' => ['Learn Islam', 'at your own pace.', 'For new Muslims, in Amharic — works offline'],
        ],
        'journey' => [
            'am' => ['ግልጽ ጉዞ፣', 'ደረጃ በደረጃ።', 'አጫጭር ትምህርቶች፣ ከመሰረቱ ጀምሮ'],
            'en' => ['A clear journey,', 'one step at a time.', 'Short lessons, from the very basics'],
        ],
        'lesson' => [
            'am' => ['ያንብቡ፣', 'ያዳምጡ።', 'ታሪኮች፣ ድምጽና ምስሎች ያሏቸው ትምህርቶች'],
            'en' => ['Read it,', 'listen to it.', 'Lessons with stories, audio and pictures'],
        ],
        'quiz' => [
            'am' => ['የተማሩትን', 'ይፈትሹ።', 'ከእያንዳንዱ ትምህርት በኋላ አጭር ፈተና'],
            'en' => ['Check what', 'you learned.', 'A short quiz after every lesson'],
        ],
        'checklist' => [
            'am' => ['መልካም ልማዶች፣', 'በየቀኑ።', 'ሶላት፣ ዚክርና የራስዎ ተግባራት'],
            'en' => ['Good habits,', 'day by day.', 'Prayers, adhkar and your own tasks'],
        ],
        'guide' => [
            'am' => ['ደረጃ በደረጃ', 'መመሪያዎች።', 'ውዱእ፣ ሶላትና ሌሎችም በምስል'],
            'en' => ['Step-by-step', 'guides.', 'Wudu, prayer and more, with pictures'],
        ],
    ];

    /** Feature graphic: [line 1, line 2, line 3 (gold)], chips. */
    private const FEATURE = [
        'am' => [['እስልምናን', 'ደረጃ በደረጃ', 'በአማርኛ ይማሩ'], ['ነጻ', 'ማስታወቂያ የለም', 'ያለ ኢንተርኔት ይሰራል']],
        'en' => [['Learn Islam', 'step by step,', 'in Amharic'], ['Free', 'No ads', 'Works offline']],
    ];

    public function handle(): int
    {
        foreach (['am', 'en'] as $locale) {
            $dir = base_path("docs/play-store/graphics/{$locale}");
            if (! is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            foreach (glob("{$dir}/screenshot-*.png") as $old) {
                unlink($old);
            }

            $n = 1;
            foreach (self::SCREENS as $file => $text) {
                $image = $this->screenshot($this->load(public_path("images/landing/en/{$file}.webp")), $text[$locale], $locale);
                imagepng($image, "{$dir}/screenshot-{$n}-{$file}.png", 9);
                $this->line("  {$locale}/screenshot-{$n}-{$file}.png");
                $n++;
            }

            imagepng($this->feature(...self::FEATURE[$locale], locale: $locale), "{$dir}/feature-graphic-1024x500.png", 9);
            $this->line("  {$locale}/feature-graphic-1024x500.png");
        }

        $this->info('Play graphics written to docs/play-store/graphics.');

        return self::SUCCESS;
    }

    /** 1080 × 1920: headline, small line, and the phone (running off the bottom edge). */
    private function screenshot(GdImage $screen, array $text, string $locale): GdImage
    {
        $x = self::X;
        [$w, $h] = [1080 * $x, 1920 * $x];
        $out = $this->background($w, $h);
        $this->roads($out, $w, (int) (1180 * $x));

        [$first, $second, $small] = $text;
        $serif = $this->font($locale, 'serif');
        $size = $this->fitSize($serif, [$first, $second], ($locale === 'am' ? 86 : 112) * $x, 940 * $x);
        $this->centred($out, $first, $serif, $size, 205 * $x, self::IVORY);
        $this->centred($out, $second, $serif, $size, (int) (205 * $x + $size * 1.32), self::GOLD);
        $sans = $this->font($locale, 'sans');
        $this->centred($out, $small, $sans, $this->fitSize($sans, [$small], 38 * $x, 960 * $x), (int) (205 * $x + $size * 1.32 + 92 * $x), self::IVORY, 30);

        // The phone: a dark bezel with the app's screen inside, top corners rounded.
        [$left, $top, $width, $bezel, $radius] = [150 * $x, 560 * $x, 780 * $x, 16 * $x, 78 * $x];
        $this->shadow($out, $left, $top, $width, $h - $top + 200 * $x, $radius);
        $this->roundedRect($out, $left, $top, $width, $h - $top + $radius, $radius, self::DEEP);
        $inner = $width - 2 * $bezel;
        $shot = $this->resample($screen, $inner, (int) round(imagesy($screen) * $inner / imagesx($screen)));
        $this->roundCorners($shot, $radius - $bezel);
        imagealphablending($out, true);
        imagecopy($out, $shot, $left + $bezel, $top + $bezel, 0, 0, imagesx($shot), min(imagesy($shot), $h - $top - $bezel));

        return $this->resample($out, 1080, 1920);
    }

    /** 1024 × 500: the app icon, RIHLA, the headline and three chips. */
    private function feature(array $lines, array $chips, string $locale): GdImage
    {
        $x = self::X;
        [$w, $h] = [1024 * $x, 500 * $x];
        $out = $this->background($w, $h);
        $this->roads($out, $w, (int) (500 * $x), .5);

        // The app icon on the left, centred.
        $plate = 290 * $x;
        $icon = $this->resample($this->load(base_path('mobile/assets/splash-icon.png')), $plate, $plate);
        imagealphablending($out, true);
        imagecopy($out, $icon, 80 * $x, (int) (($h - $plate) / 2), 0, 0, $plate, $plate);

        // On the right, centred as a block: RIHLA, the headline, the chips.
        $textLeft = 440 * $x;
        $serif = $this->font($locale, 'serif');
        $size = $this->fitSize($serif, $lines, 50 * $x, 540 * $x);
        $eyebrow = 20 * $x;
        $chipHeight = 46 * $x;
        $block = $eyebrow + 24 * $x + $size + 2 * $size * 1.3 + $size * .38 + 18 * $x + $chipHeight;
        $top = ($h - $block) / 2;

        $bold = resource_path('brand/fonts/Manrope_700Bold.ttf');
        $cx = $textLeft;
        foreach (str_split('RIHLA') as $letter) {
            $this->text($out, $letter, $bold, $eyebrow, $cx, (int) ($top + $eyebrow), self::GOLD);
            $box = imagettfbbox($eyebrow, 0, $bold, $letter);
            $cx += ($box[2] - $box[0]) + 9 * $x;
        }

        $y = $top + $eyebrow + 24 * $x + $size;
        foreach ($lines as $i => $line) {
            $this->text($out, $line, $serif, $size, $textLeft, (int) $y, $i === 2 ? self::GOLD : self::IVORY);
            $y += $size * 1.3;
        }

        // Chips: rounded outlines with light text.
        $sans = $this->font($locale, 'sans');
        $chipSize = 19 * $x;
        $cx = $textLeft;
        $cy = (int) ($y - $size * 1.3 + $size * .38 + 18 * $x);
        $ch = $chipHeight;
        foreach ($chips as $chip) {
            $box = imagettfbbox($chipSize, 0, $sans, $chip);
            $tw = $box[2] - $box[0];
            $cw = $tw + 40 * $x;
            $this->roundedRect($out, $cx, $cy, $cw, $ch, (int) ($ch / 2), [255, 255, 255], 112);
            $this->roundedRect($out, $cx + $x, $cy + $x, $cw - 2 * $x, $ch - 2 * $x, (int) ($ch / 2) - $x, self::TEAL, 30);
            $this->text($out, $chip, $sans, $chipSize, $cx + 20 * $x, $cy + (int) (($ch + $chipSize) / 2) - $x, self::IVORY);
            $cx += $cw + 14 * $x;
        }

        return $this->resample($out, 1024, 500);
    }

    // --- Drawing --------------------------------------------------------------

    /** Teal, lighter at the top left, deeper at the bottom right (drawn row by row). */
    private function background(int $w, int $h): GdImage
    {
        $out = imagecreatetruecolor($w, $h);
        for ($y = 0; $y < $h; $y++) {
            $t = $y / max(1, $h - 1);
            $c = array_map(fn ($a, $b) => (int) round($a + ($b - $a) * $t), self::TEAL_2, self::TEAL);
            imageline($out, 0, $y, $w, $y, imagecolorallocate($out, ...$c));
        }
        // A soft light in the top left corner.
        imagealphablending($out, true);
        for ($r = (int) ($w * .8); $r > 0; $r -= 50) {
            imagefilledellipse($out, 0, 0, $r * 2, $r * 2, imagecolorallocatealpha($out, 255, 255, 255, 126));
        }

        return $out;
    }

    /** The road from the logo: two gold curves with a dashed line between them, crossing the picture. */
    private function roads(GdImage $out, int $w, int $baseline, float $amplitude = 1): void
    {
        imagealphablending($out, true);
        $x = self::X;
        $curve = fn (float $t, float $shift) => (int) round($baseline + $shift + sin($t * M_PI * 1.15 + .4) * 70 * $x * $amplitude - $t * 60 * $x * $amplitude);
        $points = 160;
        foreach ([[-34 * $x, 4 * $x, 80], [34 * $x, 4 * $x, 80], [0, 3 * $x, 92]] as $i => [$shift, $thickness, $alpha]) {
            imagesetthickness($out, $thickness);
            $color = imagecolorallocatealpha($out, ...[...self::GOLD, $alpha]);
            for ($p = 0; $p < $points; $p++) {
                if ($i === 2 && $p % 4 >= 2) {
                    continue; // the dashed middle line
                }
                $t1 = $p / $points;
                $t2 = ($p + 1) / $points;
                imageline($out, (int) ($t1 * $w), $curve($t1, $shift), (int) ($t2 * $w), $curve($t2, $shift), $color);
            }
        }
        imagesetthickness($out, 1);
    }

    private function roundedRect(GdImage $out, int $x, int $y, int $w, int $h, int $r, array $rgb, int $alpha = 0): void
    {
        imagealphablending($out, true);
        $color = imagecolorallocatealpha($out, ...[...$rgb, $alpha]);
        if ($alpha > 0) {
            // Translucent: draw once into a mask so overlapping parts aren't darker.
            $layer = imagecreatetruecolor($w, $h);
            imagealphablending($layer, false);
            imagesavealpha($layer, true);
            imagefill($layer, 0, 0, imagecolorallocatealpha($layer, 0, 0, 0, 127));
            $this->roundedRect($layer, 0, 0, $w, $h, $r, $rgb);
            imagefilter($layer, IMG_FILTER_COLORIZE, 0, 0, 0, $alpha);
            imagecopy($out, $layer, $x, $y, 0, 0, $w, $h);

            return;
        }
        imagefilledrectangle($out, $x + $r, $y, $x + $w - $r - 1, $y + $h - 1, $color);
        imagefilledrectangle($out, $x, $y + $r, $x + $w - 1, $y + $h - $r - 1, $color);
        foreach ([[$x + $r, $y + $r], [$x + $w - $r - 1, $y + $r], [$x + $r, $y + $h - $r - 1], [$x + $w - $r - 1, $y + $h - $r - 1]] as [$cx, $cy]) {
            imagefilledellipse($out, $cx, $cy, 2 * $r, 2 * $r, $color);
        }
    }

    /** Makes the screenshot's top corners outside the radius transparent. */
    private function roundCorners(GdImage $image, int $r): void
    {
        imagealphablending($image, false);
        imagesavealpha($image, true);
        $color = imagecolorallocatealpha($image, 0, 0, 0, 127);
        $w = imagesx($image);
        for ($y = 0; $y < $r; $y++) {
            for ($x = 0; $x < $r; $x++) {
                if (($r - $x) ** 2 + ($r - $y) ** 2 > $r ** 2) {
                    imagesetpixel($image, $x, $y, $color);
                    imagesetpixel($image, $w - 1 - $x, $y, $color);
                }
            }
        }
    }

    /** A soft dark shadow behind the phone (blurred small, then scaled up). */
    private function shadow(GdImage $out, int $x, int $y, int $w, int $h, int $r): void
    {
        $k = 16;
        $pad = 6;
        $small = imagecreatetruecolor((int) ($w / $k) + 2 * $pad, (int) ($h / $k) + 2 * $pad);
        imagealphablending($small, false);
        imagesavealpha($small, true);
        imagefill($small, 0, 0, imagecolorallocatealpha($small, 0, 0, 0, 127));
        $this->roundedRect($small, $pad, $pad, (int) ($w / $k), (int) ($h / $k), max(1, (int) ($r / $k)), [0, 20, 22]);
        for ($i = 0; $i < 6; $i++) {
            imagefilter($small, IMG_FILTER_GAUSSIAN_BLUR);
        }
        imagefilter($small, IMG_FILTER_COLORIZE, 0, 0, 0, 60);
        $big = $this->resample($small, imagesx($small) * $k, imagesy($small) * $k);
        imagealphablending($out, true);
        imagecopy($out, $big, $x - $pad * $k, $y - $pad * $k + 30 * self::X, 0, 0, imagesx($big), imagesy($big));
    }

    private function text(GdImage $out, string $text, string $font, float $size, int $x, int $baseline, array $rgb, int $alpha = 0): void
    {
        imagealphablending($out, true);
        imagettftext($out, $size, 0, $x, $baseline, imagecolorallocatealpha($out, ...[...$rgb, $alpha]), $font, $text);
    }

    private function centred(GdImage $out, string $text, string $font, float $size, int $baseline, array $rgb, int $alpha = 0): void
    {
        $box = imagettfbbox($size, 0, $font, $text);
        $this->text($out, $text, $font, $size, (int) round((imagesx($out) - ($box[2] - $box[0])) / 2 - $box[0]), $baseline, $rgb, $alpha);
    }

    /** The largest size (up to $size) at which every line fits $maxWidth. */
    private function fitSize(string $font, array $lines, float $size, int $maxWidth): float
    {
        foreach ($lines as $line) {
            $box = imagettfbbox($size, 0, $font, $line);
            $width = $box[2] - $box[0];
            if ($width > $maxWidth) {
                $size *= $maxWidth / $width;
            }
        }

        return $size;
    }

    private function font(string $locale, string $kind): string
    {
        $file = match ([$locale, $kind]) {
            ['am', 'serif'] => 'NotoSerifEthiopic_600SemiBold.ttf',
            ['am', 'sans'] => 'NotoSansEthiopic_500Medium.ttf',
            ['en', 'serif'] => 'Newsreader_600SemiBold.ttf',
            default => 'Manrope_500Medium.ttf',
        };

        return resource_path("brand/fonts/{$file}");
    }

    private function load(string $path): GdImage
    {
        $image = is_file($path) ? @imagecreatefromstring((string) file_get_contents($path)) : false;
        if (! $image instanceof GdImage) {
            throw new RuntimeException("Can't read {$path} (run php artisan rihla:brand, and check public/images/landing/en)");
        }
        imagepalettetotruecolor($image);
        imagesavealpha($image, true);

        return $image;
    }

    private function resample(GdImage $image, int $width, int $height): GdImage
    {
        $out = imagecreatetruecolor($width, $height);
        imagealphablending($out, false);
        imagesavealpha($out, true);
        imagefill($out, 0, 0, imagecolorallocatealpha($out, 0, 0, 0, 127));
        imagecopyresampled($out, $image, 0, 0, 0, 0, $width, $height, imagesx($image), imagesy($image));

        return $out;
    }
}
