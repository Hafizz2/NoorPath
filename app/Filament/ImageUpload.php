<?php

namespace App\Filament;

use App\Support\ImageOptimizer;
use Filament\Forms\Components\FileUpload;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * The one image field used across the admin (covers, lesson pictures, …).
 *
 * Images are resized in the admin's browser before uploading (quick on slow
 * connections), then stored as compressed WebP by ImageOptimizer. Existing
 * bundled images (images/noor/…) are kept as-is.
 */
class ImageUpload
{
    public const COVER_WIDTH = 1600;

    public const CONTENT_WIDTH = 1200;

    public static function make(string $name, string $directory, int $maxWidth = self::COVER_WIDTH): FileUpload
    {
        return FileUpload::make($name)
            ->image()
            ->disk('public')
            ->directory($directory)
            // No SVG: an SVG can carry script, and editors (not only admins) upload here.
            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/gif'])
            ->maxSize(10 * 1024) // KB — before optimization
            ->imageResizeTargetWidth((string) $maxWidth)
            ->imageResizeMode('contain')
            ->imageResizeUpscale(false)
            // Don't check the file exists on the upload disk: seeded content points at
            // bundled images (images/noor/…), which Filament would otherwise drop on save.
            ->fetchFileInformation(false)
            ->helperText('Photos are resized and compressed automatically.')
            ->saveUploadedFileUsing(function (FileUpload $component, TemporaryUploadedFile $file) use ($maxWidth): ?string {
                $webp = ImageOptimizer::toWebp($file->getRealPath(), $maxWidth);

                if ($webp === null) {
                    // SVG/GIF or unreadable: store the original untouched.
                    return $file->storePubliclyAs($component->getDirectory(), $component->getUploadedFileNameForStorage($file), $component->getDiskName());
                }

                $path = trim($component->getDirectory().'/'.Str::ulid().'.webp', '/');
                $component->getDisk()->put($path, $webp, 'public');

                return $path;
            });
    }
}
