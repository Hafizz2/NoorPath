<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Starter list, managed by admins afterwards. [Amharic, English, other spellings people type].
     */
    private const CITIES = [
        ['አዲስ አበባ', 'Addis Ababa', ['addis abeba', 'adis abeba', 'adis ababa', 'addis', 'finfinne', 'a.a', 'aa']],
        ['ድሬዳዋ', 'Dire Dawa', ['diredawa', 'dire dewa', 'dredawa']],
        ['አዳማ', 'Adama', ['nazret', 'nazareth', 'nazreth']],
        ['ሀዋሳ', 'Hawassa', ['awassa', 'awasa', 'hawasa']],
        ['ባሕር ዳር', 'Bahir Dar', ['bahirdar', 'bahar dar', 'bahr dar']],
        ['መቀሌ', 'Mekelle', ['mekele', 'mekelle', 'makelle', 'mekel']],
        ['ጎንደር', 'Gondar', ['gonder']],
        ['ጅማ', 'Jimma', ['jima']],
        ['ደሴ', 'Dessie', ['dese', 'dessie', 'desse']],
        ['ሐረር', 'Harar', ['harer', 'harrar']],
        ['ጅግጅጋ', 'Jijiga', ['jigjiga']],
        ['ሻሸመኔ', 'Shashemene', ['shashamane', 'shashemane']],
        ['ቢሾፍቱ', 'Bishoftu', ['debre zeit', 'debrezeit']],
        ['ሶዶ', 'Wolaita Sodo', ['sodo', 'wolayta sodo']],
        ['አርባ ምንጭ', 'Arba Minch', ['arbaminch']],
        ['ሆሳዕና', 'Hosaena', ['hosanna', 'hossana']],
        ['ዲላ', 'Dilla', ['dila']],
        ['ነቀምቴ', 'Nekemte', ['nekemt', 'lekemt']],
        ['ደብረ ብርሃን', 'Debre Birhan', ['debre berhan', 'debrebirhan']],
        ['አሰላ', 'Asella', ['asela']],
        ['ደብረ ማርቆስ', 'Debre Markos', ['debremarkos']],
        ['ኮምቦልቻ', 'Kombolcha', ['kombolcha']],
        ['ወልዲያ', 'Woldia', ['weldiya', 'woldiya']],
        ['ከሚሴ', 'Kemise', ['kemisie']],
        ['ወራቤ', 'Werabe', ['worabe']],
        ['ሮቤ', 'Robe', ['bale robe']],
        ['ሰመራ', 'Semera', ['samara']],
        ['አሶሳ', 'Asosa', ['assosa']],
        ['ጋምቤላ', 'Gambela', ['gambella']],
        ['ሰበታ', 'Sebeta', []],
        ['ቡራዩ', 'Burayu', []],
        ['አክሱም', 'Axum', ['aksum']],
    ];

    public function up(): void
    {
        Schema::create('cities', function (Blueprint $table) {
            $table->id();
            $table->json('name'); // {"am": "አዲስ አበባ", "en": "Addis Ababa"}
            $table->unsignedInteger('order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $lookup = [];
        foreach (self::CITIES as $i => [$am, $en, $aliases]) {
            $id = DB::table('cities')->insertGetId([
                'name' => json_encode(['am' => $am, 'en' => $en], JSON_UNESCAPED_UNICODE),
                'order' => $i + 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            foreach ([$am, $en, ...$aliases] as $spelling) {
                $lookup[self::key($spelling)] = $id;
            }
        }

        Schema::table('users', fn (Blueprint $table) => $table->foreignId('city_id')->nullable()->after('phone')->constrained('cities')->nullOnDelete());
        Schema::table('mentors', fn (Blueprint $table) => $table->foreignId('city_id')->nullable()->after('phone')->constrained('cities')->nullOnDelete());

        // Users: match what they typed; anyone unmatched picks from the list on their next visit.
        foreach (DB::table('users')->whereNotNull('city')->get(['id', 'city']) as $user) {
            if ($id = $lookup[self::key($user->city)] ?? null) {
                DB::table('users')->where('id', $user->id)->update(['city_id' => $id]);
            }
        }

        // Mentors are admin-entered, so keep them visible: add any unknown city to the list.
        foreach (DB::table('mentors')->get(['id', 'city']) as $mentor) {
            $id = $lookup[self::key($mentor->city)] ?? null;
            if (! $id && filled($mentor->city)) {
                $id = DB::table('cities')->insertGetId([
                    'name' => json_encode(['am' => trim($mentor->city), 'en' => trim($mentor->city)], JSON_UNESCAPED_UNICODE),
                    'order' => 1000,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $lookup[self::key($mentor->city)] = $id;
            }
            DB::table('mentors')->where('id', $mentor->id)->update(['city_id' => $id]);
        }

        Schema::table('mentors', function (Blueprint $table) {
            $table->dropIndex(['city']);
            $table->dropColumn('city');
        });
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('city'));
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->string('city')->nullable()->after('phone'));
        Schema::table('mentors', fn (Blueprint $table) => $table->string('city')->default('')->index()->after('phone'));

        foreach (['users', 'mentors'] as $table) {
            foreach (DB::table($table)->whereNotNull('city_id')->get(['id', 'city_id']) as $row) {
                $name = json_decode(DB::table('cities')->where('id', $row->city_id)->value('name'), true);
                DB::table($table)->where('id', $row->id)->update(['city' => $name['en'] ?? $name['am'] ?? '']);
            }
            Schema::table($table, fn (Blueprint $t) => $t->dropConstrainedForeignId('city_id'));
        }

        Schema::dropIfExists('cities');
    }

    private static function key(?string $name): string
    {
        return preg_replace('/[\s.\-]+/u', ' ', mb_strtolower(trim((string) $name)));
    }
};
