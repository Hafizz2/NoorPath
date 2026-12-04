<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * On-screen pop-up messages (admin → Notifications → Pop-ups): shown once
     * to each signed-in learner when they open the web app or the phone app,
     * until they tap "OK". popup_acknowledgements records who tapped it, and
     * where, so the admin sees how many people saw each one.
     */
    public function up(): void
    {
        Schema::create('popups', function (Blueprint $table) {
            $table->id();
            $table->json('title');
            $table->json('body');
            $table->json('button_label')->nullable();
            $table->string('image')->nullable();
            $table->string('link_url')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('popup_acknowledgements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('popup_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('platform', 10)->default('web'); // web | app
            $table->timestamp('acknowledged_at');
            $table->unique(['popup_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('popup_acknowledgements');
        Schema::dropIfExists('popups');
    }
};
