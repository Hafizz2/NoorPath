<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Quiz question types beyond multiple choice (true/false, pick the picture,
 * put in order, match pairs) and a recording that can be played with any
 * question ("listen and choose"). Existing questions stay multiple choice.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->string('type')->default('choice')->after('quiz_id');
            $table->json('option_images')->nullable()->after('options'); // pick-the-picture answers
            $table->string('audio')->nullable()->after('image');
        });
    }

    public function down(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->dropColumn(['type', 'option_images', 'audio']);
        });
    }
};
