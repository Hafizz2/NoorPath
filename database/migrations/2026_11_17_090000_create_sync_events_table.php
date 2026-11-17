<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Every action the phone app sends through POST /api/v1/sync, by the id
     * the phone gave it. The unique key makes sync safe to repeat: an event
     * that arrives twice is answered from here instead of being applied again.
     */
    public function up(): void
    {
        Schema::create('sync_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->uuid('client_event_id');
            $table->string('type', 40);
            $table->timestamp('client_created_at')->nullable();
            $table->string('status', 12); // applied | rejected
            $table->json('result')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'client_event_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sync_events');
    }
};
