<?php

namespace App\Console\Commands;

use App\Filament\ImageUpload;
use App\Support\ImageOptimizer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * One-off clean-up for images uploaded before automatic optimization:
 * converts them to compressed WebP and updates every database reference.
 *
 *   php artisan noor:optimize-images --dry-run
 *   php artisan noor:optimize-images
 */
class OptimizeImages extends Command
{
    protected $signature = 'noor:optimize-images {--dry-run : Only report what would change}';

    protected $description = 'Resize & convert already-uploaded images to WebP and update references';

    /** Upload folder => max width. */
    private const FOLDERS = [
        'paths/covers' => ImageUpload::COVER_WIDTH,
        'lessons/covers' => ImageUpload::COVER_WIDTH,
        'guides/covers' => ImageUpload::COVER_WIDTH,
        'announcements' => ImageUpload::COVER_WIDTH,
        'lessons/media' => ImageUpload::CONTENT_WIDTH,
        'guides/media' => ImageUpload::CONTENT_WIDTH,
        'pages/media' => ImageUpload::CONTENT_WIDTH,
    ];

    /** Columns that can hold an upload path (plain or inside JSON). */
    private const REFERENCES = [
        'paths' => ['cover_image'],
        'lessons' => ['cover_image', 'content'],
        'guides' => ['cover_image', 'content'],
        'announcements' => ['image'],
        'pages' => ['content'],
    ];

    public function handle(): int
    {
        $disk = Storage::disk('public');
        $saved = 0;
        $converted = 0;

        foreach (self::FOLDERS as $folder => $maxWidth) {
            foreach ($disk->files($folder) as $old) {
                if (! in_array(strtolower(pathinfo($old, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'webp'], true)) {
                    continue;
                }

                $webp = ImageOptimizer::toWebp($disk->path($old), $maxWidth);
                $before = $disk->size($old);

                if ($webp === null || strlen($webp) >= $before) {
                    continue; // already small enough
                }

                $new = $folder.'/'.Str::ulid().'.webp';
                $this->line(sprintf('%s  %s → %s', $old, $this->kb($before), $this->kb(strlen($webp))));
                $saved += $before - strlen($webp);
                $converted++;

                if ($this->option('dry-run')) {
                    continue;
                }

                $disk->put($new, $webp, 'public');
                $this->replaceReferences($old, $new);
                $disk->delete($old);
            }
        }

        $this->info(sprintf('%s %d image(s), saving %s.', $this->option('dry-run') ? 'Would convert' : 'Converted', $converted, $this->kb($saved)));

        return self::SUCCESS;
    }

    private function replaceReferences(string $old, string $new): void
    {
        // JSON columns store slashes escaped ("lessons\/media\/x.png").
        $pairs = [[$old, $new], [str_replace('/', '\/', $old), str_replace('/', '\/', $new)]];

        DB::transaction(function () use ($pairs) {
            foreach (self::REFERENCES as $table => $columns) {
                foreach ($columns as $column) {
                    foreach ($pairs as [$from, $to]) {
                        DB::table($table)
                            ->where($column, 'like', '%'.addcslashes($from, '%_\\').'%')
                            ->update([$column => DB::raw('REPLACE('.DB::getQueryGrammar()->wrap($column).', '.DB::getPdo()->quote($from).', '.DB::getPdo()->quote($to).')')]);
                    }
                }
            }
        });
    }

    private function kb(int $bytes): string
    {
        return $bytes >= 1048576 ? round($bytes / 1048576, 1).' MB' : round($bytes / 1024).' KB';
    }
}
