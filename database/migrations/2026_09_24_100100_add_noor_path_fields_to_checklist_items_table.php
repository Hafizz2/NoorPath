<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('checklist_items', function (Blueprint $table) {
            $table->string('type')->default('habit')->after('slug'); // prayer | habit
            $table->string('icon')->nullable()->after('type');
            $table->boolean('is_custom')->default(false)->after('is_active');
            $table->foreignId('user_id')->nullable()->after('is_custom')->constrained('users')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('checklist_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn(['type', 'icon', 'is_custom']);
        });
    }
};
