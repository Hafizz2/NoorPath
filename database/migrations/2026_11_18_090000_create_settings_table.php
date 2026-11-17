<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Site-wide values the team edits in the admin instead of in code or .env
     * (Settings → Help & support): the support Telegram account and phone
     * number shown in the web app and the Android app.
     */
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        // Start from what the apps showed until now.
        DB::table('settings')->insert([
            ['key' => 'support_telegram', 'value' => json_encode(config('cms.support_telegram') ?: 'hafiz_j3'), 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'support_phone', 'value' => json_encode('0932018486'), 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
