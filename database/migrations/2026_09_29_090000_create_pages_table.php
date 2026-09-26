<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Admin-written pages such as "About us" (slug: about).
        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->json('title');
            $table->json('content')->nullable();
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });

        // Starter text; the admin edits it under Settings → Pages.
        DB::table('pages')->insert([
            'slug' => 'about',
            'title' => json_encode(['am' => 'ስለ እኛ', 'en' => 'About us'], JSON_UNESCAPED_UNICODE),
            'content' => json_encode([
                'am' => [
                    ['type' => 'paragraph', 'lead' => true, 'text' => 'ኑር ፓዝ አዲስ ሙስሊሞች እስልምናን በቀላሉ፣ ደረጃ በደረጃ እና በራሳቸው ቋንቋ እንዲማሩ የተዘጋጀ መተግበሪያ ነው።'],
                    ['type' => 'heading', 'text' => 'ዓላማችን'],
                    ['type' => 'paragraph', 'text' => 'ማንም ሰው ሸሃዳ ከወሰደ በኋላ ብቸኝነት እንዳይሰማው፤ ትክክለኛ እውቀትን፣ ዕለታዊ ልምምድን እና የሚረዳ ማህበረሰብን ማቅረብ።'],
                    ['type' => 'heading', 'text' => 'ያግኙን'],
                    ['type' => 'paragraph', 'text' => 'ጥያቄ ወይም አስተያየት ካለዎት በመገለጫ ገጽ ላይ ባለው «እገዛ እና ድጋፍ» ያግኙን።'],
                ],
                'en' => [
                    ['type' => 'paragraph', 'lead' => true, 'text' => 'Noor Path helps new Muslims learn Islam simply, step by step, and in their own language.'],
                    ['type' => 'heading', 'text' => 'Our mission'],
                    ['type' => 'paragraph', 'text' => 'No one should feel alone after taking their shahada. We offer trusted knowledge, daily practice and a caring community.'],
                    ['type' => 'heading', 'text' => 'Contact us'],
                    ['type' => 'paragraph', 'text' => 'Questions or feedback? Reach us through "Help & support" on your profile.'],
                ],
            ], JSON_UNESCAPED_UNICODE),
            'is_published' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('pages');
    }
};
