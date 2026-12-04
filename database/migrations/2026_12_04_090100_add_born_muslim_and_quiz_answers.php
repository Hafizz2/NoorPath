<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * born_muslim: "Muslim since birth" at sign-up (then muslim_since stays empty).
     * quiz_answers: the learner's last answers to a lesson's quiz, so "Review"
     * shows what they picked instead of starting the quiz again.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('born_muslim')->default(false)->after('muslim_since');
        });

        Schema::table('user_lesson_progress', function (Blueprint $table) {
            $table->json('quiz_answers')->nullable()->after('quiz_passed');
        });
    }

    public function down(): void
    {
        Schema::table('user_lesson_progress', fn (Blueprint $table) => $table->dropColumn('quiz_answers'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('born_muslim'));
    }
};
