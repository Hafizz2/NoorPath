<?php

namespace App\Console\Commands;

use App\Support\ContentImporter;
use Illuminate\Console\Command;

/**
 *   php artisan noor:import-content                          → replace all journeys with database/data/content-seed.json
 *   php artisan noor:import-content path/to/file.json --keep → add/update from a file, keep other journeys
 */
class ImportContent extends Command
{
    protected $signature = 'noor:import-content {file? : JSON file (default: database/data/content-seed.json)} {--keep : Update matching journeys, keep the rest}';

    protected $description = 'Import journeys, lessons and quizzes from a content JSON file';

    public function handle(): int
    {
        $file = $this->argument('file') ?? database_path('data/content-seed.json');

        if (! is_file($file)) {
            $this->error("File not found: {$file}");

            return self::FAILURE;
        }

        $replace = ! $this->option('keep');
        if ($replace && ! $this->confirm('This deletes ALL current journeys, lessons, quizzes and learners\' lesson progress, then imports the file. Continue?')) {
            return self::FAILURE;
        }

        $importer = ContentImporter::fromFile($file, $replace);

        $this->info(sprintf(
            'Imported %d journeys, %d chapters, %d lessons, %d quiz questions.',
            ...array_values($importer->counts),
        ));

        return self::SUCCESS;
    }
}
