<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Words that mean the same thing (ሰላት = ሶላት = prayer). Admins add more in Settings → Search words.
        Schema::create('search_synonyms', function (Blueprint $table) {
            $table->id();
            $table->json('terms');
            $table->timestamps();
        });

        // What people searched for and found nothing — tells admins which words or lessons are missing.
        Schema::create('search_misses', function (Blueprint $table) {
            $table->id();
            $table->string('query', 120);
            $table->string('locale', 10);
            $table->unsignedInteger('count')->default(1);
            $table->timestamp('last_searched_at');
            $table->timestamps();
            $table->unique(['query', 'locale']);
        });

        $now = now();
        DB::table('search_synonyms')->insert(array_map(fn (array $terms) => [
            'terms' => json_encode($terms, JSON_UNESCAPED_UNICODE),
            'created_at' => $now,
            'updated_at' => $now,
        ], [
            ['ሰላት', 'ሶላት', 'ሳላት', 'ሶላህ', 'prayer', 'pray', 'salah', 'salat'],
            ['ውዱእ', 'ውዱዕ', 'ውዱ', 'wudu', 'wudhu', 'ablution'],
            ['ጉስል', 'ጉሱል', 'ghusl'],
            ['ጾም', 'ፆም', 'ሶውም', 'ረመዳን', 'fasting', 'fast', 'sawm', 'ramadan'],
            ['ሸሃዳ', 'ሻሃዳ', 'ሸሀዳ', 'shahada', 'shahadah'],
            ['ቁርአን', 'ቁርዓን', 'ቁራን', 'quran', 'koran'],
            ['ዱዓ', 'ዱአ', 'dua', 'supplication'],
            ['ሀጅ', 'ሐጅ', 'hajj', 'pilgrimage'],
            ['ዘካ', 'ዘካት', 'zakat', 'zakah', 'charity'],
            ['ጠሃራ', 'ጣሀራ', 'ንጽህና', 'taharah', 'purity'],
            ['ኢማን', 'እምነት', 'iman', 'faith', 'belief'],
            ['ተውሂድ', 'ተውሒድ', 'tawhid', 'tawheed'],
            ['አዛን', 'አዘን', 'adhan', 'azan'],
            ['መስጂድ', 'መስጊድ', 'masjid', 'mosque'],
            ['ነቢይ', 'ነብይ', 'ረሱል', 'prophet', 'messenger'],
            ['ጁምዓ', 'ጁምአ', 'ጁሙዓ', 'jumuah', 'jummah', 'friday'],
        ]));
    }

    public function down(): void
    {
        Schema::dropIfExists('search_misses');
        Schema::dropIfExists('search_synonyms');
    }
};
