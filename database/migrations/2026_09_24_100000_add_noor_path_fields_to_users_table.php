<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedInteger('gems_total')->default(0)->after('points_total');
            $table->unsignedInteger('hearts_current')->default(5)->after('gems_total');
            $table->unsignedInteger('hearts_max')->default(5)->after('hearts_current');
            $table->date('muslim_since')->nullable()->after('hearts_max');
            $table->string('journey_stage')->nullable()->after('muslim_since');
            $table->boolean('prayer_reminders_enabled')->default(true)->after('journey_stage');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'gems_total',
                'hearts_current',
                'hearts_max',
                'muslim_since',
                'journey_stage',
                'prayer_reminders_enabled',
            ]);
        });
    }
};
