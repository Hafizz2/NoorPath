<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->string('image')->nullable()->after('options');
            $table->text('note_text')->nullable()->after('image');
            $table->string('note_citation')->nullable()->after('note_text');
        });
    }

    public function down(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->dropColumn(['image', 'note_text', 'note_citation']);
        });
    }
};
