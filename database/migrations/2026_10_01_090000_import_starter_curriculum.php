<?php

use App\Support\ContentImporter;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Replaces the old sample curriculum with the starter curriculum in
     * database/data/content-seed.json (Amharic first, 13 journeys).
     *
     * Later edits happen in the admin; to re-import the file on purpose use
     * `php artisan noor:import-content` (it asks before deleting anything).
     */
    public function up(): void
    {
        // Tests build their own small curriculum (the import itself is covered by ContentImportTest).
        if (app()->runningUnitTests()) {
            return;
        }

        ContentImporter::fromFile(database_path('data/content-seed.json'));
    }

    public function down(): void
    {
        // Curriculum is content, not schema — nothing to undo automatically.
    }
};
