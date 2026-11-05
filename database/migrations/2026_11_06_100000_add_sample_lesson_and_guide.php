<?php

use App\Support\SampleContent;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Adds the draft sample lesson (Surah Al-Fatiha) and guide (duas for
     * eating) that show every content block and quiz type — see
     * App\Support\SampleContent. Delete or publish them from the admin.
     */
    public function up(): void
    {
        // Tests build their own content (SampleContent is covered by SampleContentTest).
        if (app()->runningUnitTests()) {
            return;
        }

        SampleContent::install();
    }

    public function down(): void
    {
        // Content, not schema — remove it from the admin if it's not wanted.
    }
};
