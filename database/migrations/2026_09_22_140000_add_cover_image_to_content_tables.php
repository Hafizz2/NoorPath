<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('paths', function (Blueprint $table) {
            $table->string('cover_image')->nullable()->after('description');
            $table->string('icon')->nullable()->after('cover_image');
            $table->string('color')->nullable()->after('icon');
        });

        Schema::table('lessons', function (Blueprint $table) {
            $table->string('cover_image')->nullable()->after('summary');
        });
    }

    public function down(): void
    {
        Schema::table('paths', function (Blueprint $table) {
            $table->dropColumn(['cover_image', 'icon', 'color']);
        });

        Schema::table('lessons', function (Blueprint $table) {
            $table->dropColumn('cover_image');
        });
    }
};
