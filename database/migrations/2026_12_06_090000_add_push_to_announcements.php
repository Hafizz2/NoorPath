<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** An announcement can also go out as a push notification (once, when it is published). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('announcements', function (Blueprint $table) {
            $table->boolean('push_requested')->default(false)->after('is_published');
            $table->timestamp('pushed_at')->nullable()->after('push_requested');
        });
    }

    public function down(): void
    {
        Schema::table('announcements', function (Blueprint $table) {
            $table->dropColumn(['push_requested', 'pushed_at']);
        });
    }
};
