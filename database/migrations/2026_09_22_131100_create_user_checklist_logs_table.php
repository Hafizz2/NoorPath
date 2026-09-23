<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_checklist_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('checklist_item_id')->constrained('checklist_items')->cascadeOnDelete();
            $table->date('log_date');
            $table->timestamp('completed_at');

            $table->unique(['user_id', 'checklist_item_id', 'log_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_checklist_logs');
    }
};
