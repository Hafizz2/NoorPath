<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phone notifications (Web Push): one row per phone/browser a learner
 * allowed notifications on, and their daily reminder settings.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('push_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('endpoint');
            $table->char('endpoint_hash', 64)->unique(); // endpoints are long URLs; unique on their hash
            $table->string('public_key');
            $table->string('auth_token');
            $table->string('content_encoding', 20)->default('aes128gcm');
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('reminders_enabled')->default(true)->after('last_activity_date');
            $table->unsignedTinyInteger('reminder_hour')->default(19)->after('reminders_enabled'); // learner's local time
            $table->date('last_reminded_on')->nullable()->after('reminder_hour');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('push_subscriptions');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['reminders_enabled', 'reminder_hour', 'last_reminded_on']);
        });
    }
};
