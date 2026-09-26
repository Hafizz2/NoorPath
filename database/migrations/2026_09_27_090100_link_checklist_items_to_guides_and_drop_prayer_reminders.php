<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A daily task (e.g. "Morning adhkar") can open a guide explaining it.
        Schema::table('checklist_items', function (Blueprint $table) {
            $table->foreignId('guide_id')->nullable()->after('lesson_id')->constrained('guides')->nullOnDelete();
        });

        // The prayer-reminder feature was removed.
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('prayer_reminders_enabled');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('prayer_reminders_enabled')->default(true)->after('journey_stage');
        });

        Schema::table('checklist_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('guide_id');
        });
    }
};
