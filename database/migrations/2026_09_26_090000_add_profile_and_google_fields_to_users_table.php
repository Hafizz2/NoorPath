<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 30)->nullable()->after('email');
            $table->string('city')->nullable()->after('phone');
            $table->string('google_id')->nullable()->unique()->after('password');
            $table->string('avatar_url')->nullable()->after('google_id');
            // Google sign-ups have no local password.
            $table->string('password')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['google_id']);
            $table->dropColumn(['phone', 'city', 'google_id', 'avatar_url']);
            $table->string('password')->nullable(false)->change();
        });
    }
};
