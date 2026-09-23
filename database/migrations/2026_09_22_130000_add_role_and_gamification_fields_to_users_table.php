<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('user')->after('password');
            $table->string('locale', 5)->default('am')->after('role');
            $table->unsignedInteger('points_total')->default(0)->after('locale');
            $table->unsignedInteger('current_streak_days')->default(0)->after('points_total');
            $table->unsignedInteger('longest_streak_days')->default(0)->after('current_streak_days');
            $table->date('last_activity_date')->nullable()->after('longest_streak_days');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'role',
                'locale',
                'points_total',
                'current_streak_days',
                'longest_streak_days',
                'last_activity_date',
            ]);
        });
    }
};
