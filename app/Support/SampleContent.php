<?php

namespace App\Support;

use App\Models\Guide;
use App\Models\Lesson;
use App\Models\Level;
use App\Models\Path;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * A sample lesson (Surah Al-Fatiha, in the Prayer journey) and a sample
 * guide (duas for eating), in Amharic, that use every kind of content block
 * and every quiz question type — so the team can see each one in the app
 * and copy the pattern. Both are drafts: admins and editors can open them
 * (Course Builder → Preview), learners don't see them until published.
 *
 * Their files live in database/data/samples and are copied to the public
 * disk under samples/. The recordings are gentle placeholder chimes, to be
 * replaced with a real recitation from the lesson editor.
 *
 * Safe to run again: it updates the same lesson and guide.
 */
class SampleContent
{
    public const LESSON_SLUG = 'sample-surah-al-fatiha';

    public const GUIDE_SLUG = 'sample-duas-for-eating';

    private const DIR = 'samples';

    public static function install(): void
    {
        self::copyFiles();

        DB::transaction(function () {
            self::lesson();
            self::guide();
        });
    }

    private static function copyFiles(): void
    {
        $disk = Storage::disk('public');

        foreach (glob(database_path('data/samples/*')) as $file) {
            $target = self::DIR.'/'.basename($file);
            if (! $disk->exists($target)) {
                $disk->put($target, file_get_contents($file), 'public');
            }
        }
    }

    private static function file(string $name): string
    {
        return self::DIR.'/'.$name;
    }

    private static function lesson(): void
    {
        $path = Path::where('slug', 'path-03-prayer')->first()
            ?? Path::orderBy('order')->first()
            ?? Path::create(['slug' => 'samples', 'title' => ['am' => 'ናሙናዎች'], 'icon' => 'book', 'color' => 'amber', 'order' => 99, 'is_published' => false]);

        $level = Level::updateOrCreate(
            ['path_id' => $path->id, 'slug' => 'sample-level'],
            ['title' => ['am' => 'ናሙና ደረጃ'], 'order' => (int) $path->levels()->max('order') + 1, 'is_published' => false],
        );

        $lesson = Lesson::updateOrCreate(
            ['level_id' => $level->id, 'slug' => self::LESSON_SLUG],
            [
                'title' => ['am' => 'ሱረቱል ፋቲሓ'],
                'summary' => ['am' => 'በእያንዳንዱ ረከዓ የምናነበው የቁርኣን መክፈቻ — ናሙና ትምህርት'],
                'cover_image' => self::file('fatiha-cover.webp'),
                'content' => ['am' => self::lessonBlocks()],
                'status' => 'complete',
                'points' => 20,
                'order' => 1,
                'is_published' => false,
            ],
        );

        $quiz = $lesson->quiz()->firstOrCreate([], ['pass_percent' => 60]);
        $quiz->questions()->delete();

        foreach (self::questions() as $i => $question) {
            $quiz->questions()->create([
                'type' => $question['type'],
                'question' => ['am' => $question['question']],
                'options' => ['am' => $question['options'] ?? []],
                'option_images' => $question['option_images'] ?? null,
                'audio' => $question['audio'] ?? null,
                'correct_index' => $question['correct'] ?? 0,
                'explanation' => ['am' => $question['explanation']],
                'points' => 5,
                'order' => $i + 1,
            ]);
        }
    }

    private static function lessonBlocks(): array
    {
        $fatiha = "بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ\nالْحَمْدُ لِلَّهِ رَبِّ الْعَالَمِينَ\nالرَّحْمَٰنِ الرَّحِيمِ\nمَالِكِ يَوْمِ الدِّينِ\nإِيَّاكَ نَعْبُدُ وَإِيَّاكَ نَسْتَعِينُ\nاهْدِنَا الصِّرَاطَ الْمُسْتَقِيمَ\nصِرَاطَ الَّذِينَ أَنْعَمْتَ عَلَيْهِمْ غَيْرِ الْمَغْضُوبِ عَلَيْهِمْ وَلَا الضَّالِّينَ";

        return [
            ['type' => 'hero', 'title' => 'ሱረቱል ፋቲሓ', 'eyebrow' => 'ናሙና ትምህርት · ሁሉንም የይዘት ዓይነቶች ያሳያል', 'read_time' => '8 ደቂቃ', 'image' => self::file('fatiha-cover.webp')],
            ['type' => 'paragraph', 'lead' => true, 'text' => 'ሱረቱል ፋቲሓ የቁርኣን **የመጀመሪያው ሱራ** ነው። «ፋቲሓ» ማለት «መክፈቻ» ማለት ነው — ቁርኣን በእሷ ይከፈታል፤ እያንዳንዱ ሶላትም ያለ እሷ አይሟላም።'],
            ['type' => 'heading', 'text' => 'ለምን ይህን ያህል አስፈላጊ ሆነች?'],
            ['type' => 'paragraph', 'text' => "በቀን በሚሰገዱት አምስቱ ግዴታ ሶላቶች ውስጥ ፋቲሓ **17 ጊዜ** ትነበባለች — በእያንዳንዱ ረከዓ አንድ ጊዜ።\nሰባት አንቀጾች ብቻ ስላሏት በጥቂት ቀናት ውስጥ በቃል መያዝ ይቻላል።"],
            ['type' => 'quote', 'text' => 'የመጽሐፉን መክፈቻ (ፋቲሓን) ያላነበበ ሰው ሶላት የለውም።', 'citation' => 'ቡኻሪ 756 እና ሙስሊም 394'],
            ['type' => 'arabic', 'arabic' => 'بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ', 'transliteration' => 'ቢስሚላሂ ረሕማኒ ረሒም', 'translation' => 'እጅግ በጣም ሩኅሩኅ በጣም አዛኝ በሆነው በአላህ ስም', 'citation' => 'ቁርኣን 1:1', 'audio' => self::file('bismillah-sample.m4a')],
            ['type' => 'audio', 'audio' => self::file('fatiha-sample.m4a'), 'title' => 'ሙሉውን ሱራ ያዳምጡ (ናሙና ድምፅ — በቃሪእ ንባብ ይተኩት)', 'transcript' => $fatiha],
            ['type' => 'image', 'url' => 'images/noor/quran.svg', 'caption' => 'ፋቲሓ በቁርኣን የመጀመሪያው ገጽ ላይ ትገኛለች።', 'alt' => 'የተከፈተ ቁርኣን'],
            ['type' => 'gallery', 'images' => [self::file('fatiha-gallery-1.webp'), self::file('fatiha-gallery-2.webp'), self::file('fatiha-gallery-3.webp')], 'caption' => 'ስለ ፋቲሓ ሦስት ነገሮች — ለማየት ወደ ጎን ያንሸራቱ'],
            ['type' => 'heading', 'text' => 'በሶላት ውስጥ እንዴት ትነበባለች?'],
            ['type' => 'step', 'title' => 'ወደ ቂብላ ዞረው ይቁሙ', 'badge' => 'ቂያም', 'text' => 'ተክቢር («አላሁ አክበር») ብለው ሶላቱን ከጀመሩ በኋላ እጆችዎን በደረትዎ ላይ ያድርጉ።', 'image' => 'images/noor/salah.svg'],
            ['type' => 'step', 'title' => 'ተዐዉዝና በስመላህ ይበሉ', 'text' => '«አዑዙ ቢላሂ ሚነ ሸይጧኒ ረጂም» ከዚያም «ቢስሚላሂ ረሕማኒ ረሒም» ይበሉ።'],
            ['type' => 'step', 'title' => 'ፋቲሓን ያንብቡ፣ «አሚን» ይበሉ', 'badge' => 'በእያንዳንዱ ረከዓ', 'text' => 'ሰባቱን አንቀጾች በቅደም ተከተል ያንብቡ። ሲጨርሱ **«አሚን»** (አላህ ሆይ ተቀበለን) ይበሉ።'],
            ['type' => 'video', 'source' => 'upload', 'video_file' => self::file('fatiha-steps.mp4'), 'poster' => self::file('fatiha-steps.webp'), 'caption' => 'ሦስቱ ደረጃዎች በአጭሩ', 'duration' => '0:10'],
            ['type' => 'list', 'items' => [['text' => 'ፋቲሓ **7 አንቀጾች** አሏት።'], ['text' => 'በእያንዳንዱ ረከዓ ትነበባለች።'], ['text' => 'ስትጨርሱ «አሚን» ይባላል።']]],
            ['type' => 'note', 'label' => 'ጠቃሚ ምክር', 'text' => 'በቀን አንድ አንቀጽ ብቻ ይያዙ። በሳምንት ውስጥ ሙሉ ሱራዋን በቃልዎ ያውቃሉ — በዝግታ (0.75×) ማዳመጥ ይረዳል።'],
            ['type' => 'flashcards', 'title' => 'የፋቲሓ ቃላት', 'cards' => [
                ['front' => 'الْحَمْدُ', 'back' => 'ምስጋና'],
                ['front' => 'رَبِّ الْعَالَمِينَ', 'back' => 'የዓለማት ጌታ'],
                ['front' => 'يَوْمِ الدِّينِ', 'back' => 'የፍርዱ ቀን'],
                ['front' => 'نَعْبُدُ', 'back' => 'እናመልካለን'],
                ['front' => 'نَسْتَعِينُ', 'back' => 'እርዳታ እንለምናለን'],
                ['front' => 'الصِّرَاطَ الْمُسْتَقِيمَ', 'back' => 'ቀጥተኛው መንገድ'],
            ]],
            ['type' => 'check', 'question' => 'ሱረቱል ፋቲሓ ስንት አንቀጾች አሏት?', 'options' => ['አምስት', 'ሰባት', 'አስር'], 'correct' => 1, 'explanation' => 'ፋቲሓ ሰባት አንቀጾች አሏት።'],
            ['type' => 'accordion', 'title' => 'ተደጋጋሚ ጥያቄዎች', 'items' => [
                ['title' => 'ገና በቃሌ ካልያዝኳት ምን ላድርግ?', 'text' => 'ተስፋ አይቁረጡ። ቀስ በቀስ ይማሩ፤ እስከዚያው ድረስ ምን ማለት እንዳለብዎ የአካባቢዎን ኢማም ወይም አስተማሪ ይጠይቁ።'],
                ['title' => '«አሚን» ማለት ምን ማለት ነው?', 'text' => '«አላህ ሆይ ተቀበለን» ማለት ነው። ፋቲሓን ከጨረሱ በኋላ ይባላል።'],
                ['title' => 'ትርጉሙን ማወቅ ግዴታ ነው?', 'text' => 'በአረብኛ ማንበብ ያስፈልጋል፤ ትርጉሙን ማወቅ ግን ሶላትዎን **በልብ ተገኝተው** እንዲሰግዱ ይረዳዎታል።'],
            ]],
            ['type' => 'file', 'file' => self::file('fatiha-worksheet.pdf'), 'file_name' => 'fatiha-worksheet.pdf', 'title' => 'የፋቲሓ የመማሪያ ወረቀት (PDF)'],
            ['type' => 'divider'],
            ['type' => 'paragraph', 'text' => 'ሲዘጋጁ ከታች ያለውን ጥያቄ ይሞክሩ — ስድስቱም የጥያቄ ዓይነቶች አሉበት።'],
        ];
    }

    private static function questions(): array
    {
        return [
            ['type' => 'choice', 'question' => 'በእያንዳንዱ ረከዓ የሚነበበው ሱራ የትኛው ነው?', 'options' => ['ሱረቱል ኢኽላስ', 'ሱረቱል ፋቲሓ', 'ሱረቱል ናስ'], 'correct' => 1,
                'explanation' => 'ፋቲሓ በእያንዳንዱ ረከዓ ትነበባለች።'],
            ['type' => 'true_false', 'question' => 'ሱረቱል ፋቲሓ የቁርኣን የመጀመሪያው ሱራ ነው።', 'correct' => 0,
                'explanation' => 'ትክክል — «ፋቲሓ» ማለት «መክፈቻ» ማለት ነው።'],
            ['type' => 'image_choice', 'question' => 'ቁርኣንን የሚያሳየው ምስል የትኛው ነው?', 'options' => ['', '', '', ''],
                'option_images' => ['images/noor/salah.svg', 'images/noor/quran.svg', 'images/noor/ramadan.svg', 'images/noor/wudu.svg'], 'correct' => 1,
                'explanation' => 'ሁለተኛው ምስል የተከፈተ ቁርኣን ነው።'],
            ['type' => 'order', 'question' => 'የመጀመሪያዎቹን አራት አንቀጾች በቅደም ተከተል ያስቀምጡ።',
                'options' => ['بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ', 'الْحَمْدُ لِلَّهِ رَبِّ الْعَالَمِينَ', 'الرَّحْمَٰنِ الرَّحِيمِ', 'مَالِكِ يَوْمِ الدِّينِ'],
                'explanation' => 'በስመላህ፣ አል-ሐምዱ፣ አር-ረሕማን፣ ማሊኪ — ይህ የሱራዋ መጀመሪያ ነው።'],
            ['type' => 'match', 'question' => 'እያንዳንዱን ቃል ከትርጉሙ ጋር ያዛምዱ።',
                'options' => [['الْحَمْدُ', 'ምስጋና'], ['نَعْبُدُ', 'እናመልካለን'], ['يَوْمِ الدِّينِ', 'የፍርዱ ቀን'], ['الصِّرَاطَ', 'መንገድ']],
                'explanation' => 'እነዚህን ቃላት ማወቅ ሶላትዎን እንዲረዱት ያግዛል።'],
            ['type' => 'choice', 'question' => 'ቅጂውን ያዳምጡ። ፋቲሓ ካለቀች በኋላ የሚባለው ቃል ምንድን ነው?', 'options' => ['ሱብሓነላህ', 'አሚን', 'አላሁ አክበር'], 'correct' => 1,
                'audio' => self::file('fatiha-sample.m4a'), 'explanation' => '«አሚን» — አላህ ሆይ ተቀበለን።'],
        ];
    }

    private static function guide(): void
    {
        Guide::updateOrCreate(['slug' => self::GUIDE_SLUG], [
            'category' => 'daily-life',
            'title' => ['am' => 'ከምግብ በፊትና በኋላ የሚባሉ ዱዓዎች'],
            'summary' => ['am' => 'ከመብላት በፊት፣ ረስተው ሲያስታውሱ እና ከበሉ በኋላ የሚባሉ አጫጭር ዱዓዎች።'],
            'cover_image' => 'images/noor/ramadan.svg',
            'content' => ['am' => [
                ['type' => 'paragraph', 'lead' => true, 'text' => 'መብላት እንኳን ዒባዳ ሊሆን ይችላል። በአላህ ስም ጀምረው በምስጋና ሲጨርሱ እያንዳንዱ ምግብ **የአላህ ስጦታ** መሆኑን ያስታውሳሉ።'],
                ['type' => 'quote', 'text' => 'አንተ ልጅ ሆይ! የአላህን ስም አውሳ፣ በቀኝ እጅህ ብላ፣ ከፊት ለፊትህም ብላ።', 'citation' => 'ቡኻሪ 5376 እና ሙስሊም 2022'],
                ['type' => 'heading', 'text' => 'ከመብላት በፊት'],
                ['type' => 'arabic', 'arabic' => 'بِسْمِ اللَّهِ', 'transliteration' => 'ቢስሚላህ', 'translation' => 'በአላህ ስም', 'citation' => 'ቡኻሪ 5376', 'audio' => self::file('food-dua-sample.m4a')],
                ['type' => 'heading', 'text' => 'መጀመሪያ ላይ ረስተው ከሆነ'],
                ['type' => 'arabic', 'arabic' => 'بِسْمِ اللَّهِ أَوَّلَهُ وَآخِرَهُ', 'transliteration' => 'ቢስሚላሂ አወለሁ ወኣኺረሁ', 'translation' => 'በመጀመሪያውም በመጨረሻውም በአላህ ስም', 'citation' => 'አቡ ዳውድ 3767፣ ቲርሚዚ 1858'],
                ['type' => 'heading', 'text' => 'ከበሉ በኋላ'],
                ['type' => 'arabic', 'arabic' => 'الْحَمْدُ لِلَّهِ الَّذِي أَطْعَمَنِي هَذَا وَرَزَقَنِيهِ مِنْ غَيْرِ حَوْلٍ مِنِّي وَلَا قُوَّةٍ', 'transliteration' => 'አልሐምዱ ሊላሂ ለዚ አጥዐመኒ ሃዛ ወረዘቀኒሂ ሚን ገይሪ ሐውሊን ሚኒ ወላ ቁውዋህ', 'translation' => 'ይህን ያበላኝና ከእኔ ምንም ብልሃትና ኃይል ሳይኖር የሰጠኝ አላህ ምስጋና ይገባው', 'citation' => 'አቡ ዳውድ 4023፣ ቲርሚዚ 3458'],
                ['type' => 'heading', 'text' => 'የአመጋገብ ሱና በአጭሩ'],
                ['type' => 'step', 'title' => 'እጅዎን ይታጠቡ', 'text' => 'ንጹሕ እጅ ለጤናም ለአደብም ይጠቅማል።'],
                ['type' => 'step', 'title' => '«ቢስሚላህ» ይበሉ', 'text' => 'ከመጀመሪያው ጉርሻ በፊት።'],
                ['type' => 'step', 'title' => 'በቀኝ እጅዎ ይብሉ', 'badge' => 'ሱና', 'text' => 'ከፊት ለፊትዎ ካለው ይብሉ፤ ምግብን አያነውሩ።'],
                ['type' => 'step', 'title' => 'አላህን ያመስግኑ', 'text' => 'ከላይ ያለውን ዱዓ ይበሉ፤ ካልያዙት ቢያንስ «አልሐምዱሊላህ» ይበሉ።'],
                ['type' => 'flashcards', 'title' => 'ለመያዝ', 'cards' => [
                    ['front' => 'بِسْمِ اللَّهِ', 'back' => 'በአላህ ስም — ከመብላት በፊት'],
                    ['front' => 'أَوَّلَهُ وَآخِرَهُ', 'back' => 'በመጀመሪያውም በመጨረሻውም — ረስተው ሲያስታውሱ'],
                    ['front' => 'الْحَمْدُ لِلَّهِ', 'back' => 'ምስጋና ለአላህ — ከበሉ በኋላ'],
                ]],
                ['type' => 'accordion', 'title' => 'ጥያቄዎች', 'items' => [
                    ['title' => 'ዱዓውን በአማርኛ ማለት እችላለሁ?', 'text' => 'አረብኛውን እስኪይዙ ድረስ ትርጉሙን በልብዎ እያሰቡ መጀመር ይችላሉ፤ ቀስ በቀስ አረብኛውን ይማሩ።'],
                    ['title' => 'ከሌሎች ጋር ስበላስ?', 'text' => 'እያንዳንዱ ሰው ለራሱ «ቢስሚላህ» ይላል። በድምፅ ማለት ሌሎችን ያስታውሳል።'],
                ]],
                ['type' => 'check', 'question' => 'መጀመሪያ ላይ «ቢስሚላህ» ማለት ከረሱ ምን ይላሉ?', 'options' => ['ምንም አይባልም', 'ቢስሚላሂ አወለሁ ወኣኺረሁ', 'አሚን'], 'correct' => 1, 'explanation' => 'ልክ እንዳስታወሱ «ቢስሚላሂ አወለሁ ወኣኺረሁ» ይላሉ።'],
                ['type' => 'note', 'label' => 'ጠቃሚ ምክር', 'text' => 'በቤትዎ የምግብ ቦታ አጠገብ እነዚህን ዱዓዎች ጽፈው ይለጥፉ — ቤተሰብዎም አብረው ይማራሉ።'],
            ]],
            'order' => (int) Guide::max('order') + 1,
            'is_featured' => false,
            'is_published' => false,
        ]);
    }
}
