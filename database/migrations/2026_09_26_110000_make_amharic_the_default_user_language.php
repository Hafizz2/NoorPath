<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Amharic is now the default. Until this release nobody could pick a
     * language, so every account's "en" was just the old default.
     */
    public function up(): void
    {
        DB::table('users')->where('locale', 'en')->orWhereNull('locale')->update(['locale' => 'am']);
    }

    public function down(): void
    {
        //
    }
};
