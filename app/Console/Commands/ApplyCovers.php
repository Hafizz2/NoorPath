<?php

namespace App\Console\Commands;

use App\Filament\ImageUpload;
use App\Models\Guide;
use App\Models\Path;
use App\Support\ContentImporter;
use App\Support\ImageOptimizer;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * Sets the designed Amharic covers in resources/covers as the cover image of
 * their journeys and guides. Each PNG is converted to WebP and stored where
 * the admin's uploads go (paths/covers, guides/covers).
 *
 * A guide that doesn't exist yet (ghusl, tayammum, adhan) is first created
 * from database/data/guides/daily-guides.json. Existing guides are not
 * re-imported, so edits made in the admin stay.
 *
 *   php artisan noor:apply-covers --dry-run         → show what would change
 *   php artisan noor:apply-covers                   → set every cover
 *   php artisan noor:apply-covers --only-missing    → keep covers that are already set
 */
class ApplyCovers extends Command
{
    protected $signature = 'noor:apply-covers
        {--dry-run : Only report what would change}
        {--only-missing : Skip journeys and guides that already have a cover}';

    protected $description = 'Set the designed covers (resources/covers) on their journeys and guides';

    /** Cover file => guide slug, where the two differ. */
    private const GUIDE_ALIASES = [
        'guide-food-duas' => 'sample-duas-for-eating',
    ];

    public function handle(): int
    {
        $files = glob(resource_path('covers/*.png')) ?: [];
        if (! $files) {
            $this->error('No covers found in resources/covers.');

            return self::FAILURE;
        }

        $newGuides = $this->createMissingGuides((bool) $this->option('dry-run'));

        $disk = Storage::disk('public');
        $set = $skipped = 0;

        foreach ($files as $file) {
            $name = pathinfo($file, PATHINFO_FILENAME);
            [$model, $folder] = $this->target($name);

            if (! $model && in_array($name, $newGuides, true)) {
                $this->line("  Guide {$name}: would be created, then ← {$name}.png");
                $set++;

                continue;
            }

            if (! $model) {
                $this->warn("  {$name}: no matching journey or guide — skipped");
                $skipped++;

                continue;
            }

            $label = class_basename($model).' '.$model->slug;

            if ($this->option('only-missing') && filled($model->cover_image)) {
                $this->line("  {$label}: already has a cover — kept");
                $skipped++;

                continue;
            }

            if ($this->option('dry-run')) {
                $this->line("  {$label} ← {$name}.png");
                $set++;

                continue;
            }

            // No WebP support in this PHP: keep the PNG.
            $webp = ImageOptimizer::toWebp($file, ImageUpload::COVER_WIDTH);
            $bytes = $webp ?? (string) file_get_contents($file);

            // The content hash in the name stops phones and browsers keeping an old cached copy.
            $versioned = "{$folder}/{$model->slug}-".substr(md5($bytes), 0, 8).($webp === null ? '.png' : '.webp');
            $disk->put($versioned, $bytes);

            $old = $model->cover_image;
            $model->cover_image = $versioned;
            $model->save();

            if ($old && $old !== $versioned && ! str_starts_with($old, 'http') && ! str_starts_with($old, 'images/')
                && str_starts_with($old, "{$folder}/{$model->slug}-")) {
                $disk->delete($old); // an earlier run's file
            }

            $this->info("  {$label} ← {$versioned}");
            $set++;
        }

        $this->newLine();
        $this->info(($this->option('dry-run') ? 'Would set' : 'Set')." {$set} covers, skipped {$skipped}.");

        return self::SUCCESS;
    }

    /** @return array{0: ?Model, 1: string} */
    private function target(string $name): array
    {
        if (str_starts_with($name, 'journey-')) {
            return [Path::where('slug', 'path-'.substr($name, strlen('journey-')))->first(), 'paths/covers'];
        }

        if (str_starts_with($name, 'guide-')) {
            return [Guide::where('slug', self::GUIDE_ALIASES[$name] ?? $name)->first(), 'guides/covers'];
        }

        return [null, ''];
    }

    /**
     * Imports only the guides from daily-guides.json that aren't in the database yet.
     *
     * @return list<string> the slugs of those guides
     */
    private function createMissingGuides(bool $dryRun): array
    {
        $file = database_path('data/guides/daily-guides.json');
        $guides = json_decode((string) file_get_contents($file), true)['guides'] ?? [];

        $missing = array_values(array_filter($guides, fn (array $g) => ! Guide::where('slug', $g['id'])->exists()));
        if (! $missing || $dryRun) {
            return array_column($missing, 'id');
        }

        (new ContentImporter)->import(['paths' => [], 'guides' => $missing], false);

        foreach ($missing as $g) {
            $this->info("  Created guide {$g['id']} ({$g['title_am']})");
        }

        return array_column($missing, 'id');
    }
}
