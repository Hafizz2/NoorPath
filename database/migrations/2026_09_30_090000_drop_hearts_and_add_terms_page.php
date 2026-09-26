<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Quizzes can be retried as often as people like — no hearts.
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['hearts_current', 'hearts_max']));

        // Sample Terms & Privacy text, linked from sign-up. Edit under Settings → Pages.
        if (DB::table('pages')->where('slug', 'terms')->exists()) {
            return;
        }

        $am = [
            ['type' => 'paragraph', 'lead' => true, 'text' => 'እነዚህ ውሎች ኑር ፓዝን ሲጠቀሙ የሚመለከቱዎትን ደንቦች እና የግል መረጃዎን እንዴት እንደምንይዝ ያብራራሉ። መለያ በመፍጠር በእነዚህ ውሎች ይስማማሉ።'],
            ['type' => 'heading', 'text' => '1. አገልግሎቱ'],
            ['type' => 'paragraph', 'text' => 'ኑር ፓዝ አዲስ ሙስሊሞች እስልምናን እንዲማሩ የሚያግዝ ነፃ የትምህርት መተግበሪያ ነው። ትምህርቶቹ አጠቃላይ መመሪያ ናቸው፤ ለግል ሃይማኖታዊ ጥያቄዎች የታመነ ዓሊም ወይም ኢማም ያማክሩ።'],
            ['type' => 'heading', 'text' => '2. መለያዎ'],
            ['type' => 'list', 'items' => [
                ['text' => 'ትክክለኛ መረጃ ያስገቡ፤ የይለፍ ቃልዎን በሚስጥር ይያዙ።'],
                ['text' => 'በመለያዎ ለሚፈጸሙ ተግባራት እርስዎ ኃላፊነት አለብዎት።'],
                ['text' => 'ዕድሜዎ ከ13 ዓመት በታች ከሆነ የወላጅ ወይም የአሳዳጊ ፈቃድ ያስፈልጋል።'],
            ]],
            ['type' => 'heading', 'text' => '3. በማህበረሰቡ ውስጥ ሥነ ምግባር'],
            ['type' => 'list', 'items' => [
                ['text' => 'ሌሎችን በአክብሮት ይያዙ፤ ስድብ፣ ጥላቻ እና ትንኮሳ አይፈቀዱም።'],
                ['text' => 'የሌሎችን የግል መረጃ አያጋሩ።'],
                ['text' => 'ልጥፎች ከመታተማቸው በፊት ይገመገማሉ፤ ደንቡን የሚጥሱ ልጥፎችን ወይም መለያዎችን ልናስወግድ እንችላለን።'],
            ]],
            ['type' => 'heading', 'text' => '4. የምንሰበስበው መረጃ'],
            ['type' => 'paragraph', 'text' => 'ስም፣ ኢሜይል፣ ስልክ ቁጥር፣ ከተማ፣ በእስልምና የቆዩበት ጊዜ እና በመተግበሪያው ውስጥ ያለዎት እድገት (የተጠናቀቁ ትምህርቶች፣ ዕለታዊ ተግባራት)።'],
            ['type' => 'heading', 'text' => '5. መረጃዎን እንዴት እንጠቀማለን'],
            ['type' => 'paragraph', 'text' => 'መረጃዎን ትምህርቶችን ለእርስዎ ለማስማማት፣ በአቅራቢያዎ ያሉ አማካሪዎችን ለማሳየት እና አገልግሎቱን ለማሻሻል ብቻ እንጠቀማለን። መረጃዎን አንሸጥም። ስልክ ቁጥርዎ ለሌሎች ተጠቃሚዎች አይታይም።'],
            ['type' => 'heading', 'text' => '6. መረጃዎን ማስተዳደር'],
            ['type' => 'paragraph', 'text' => 'መረጃዎን ለማየት፣ ለማስተካከል ወይም መለያዎን ለማጥፋት በመገለጫ ገጽ ላይ ባለው «እገዛ እና ድጋፍ» ያግኙን።'],
            ['type' => 'heading', 'text' => '7. ለውጦች'],
            ['type' => 'paragraph', 'text' => 'እነዚህን ውሎች ልናሻሽል እንችላለን። ትልቅ ለውጥ ሲኖር በመተግበሪያው ውስጥ እናሳውቃለን።'],
            ['type' => 'note', 'label' => 'ማሳሰቢያ', 'text' => 'ይህ ናሙና ጽሑፍ ነው። ከመጀመርዎ በፊት በሕግ ባለሙያ ያስገምግሙት።'],
        ];

        $en = [
            ['type' => 'paragraph', 'lead' => true, 'text' => 'These terms explain the rules for using Noor Path and how we handle your personal information. By creating an account you agree to them.'],
            ['type' => 'heading', 'text' => '1. The service'],
            ['type' => 'paragraph', 'text' => 'Noor Path is a free learning app that helps new Muslims learn Islam. Lessons are general guidance; for personal religious questions, please consult a trusted scholar or imam.'],
            ['type' => 'heading', 'text' => '2. Your account'],
            ['type' => 'list', 'items' => [
                ['text' => 'Give accurate information and keep your password private.'],
                ['text' => 'You are responsible for activity on your account.'],
                ['text' => 'If you are under 13, you need permission from a parent or guardian.'],
            ]],
            ['type' => 'heading', 'text' => '3. Community conduct'],
            ['type' => 'list', 'items' => [
                ['text' => 'Treat others with respect — no insults, hate or harassment.'],
                ['text' => 'Do not share other people\'s personal information.'],
                ['text' => 'Posts are reviewed before they appear; we may remove posts or accounts that break these rules.'],
            ]],
            ['type' => 'heading', 'text' => '4. Information we collect'],
            ['type' => 'paragraph', 'text' => 'Your name, email, phone number, city, how long you have been Muslim, and your progress in the app (completed lessons, daily tasks).'],
            ['type' => 'heading', 'text' => '5. How we use it'],
            ['type' => 'paragraph', 'text' => 'Only to tailor your learning, show mentors near you and improve the service. We never sell your data. Your phone number is not shown to other users.'],
            ['type' => 'heading', 'text' => '6. Managing your data'],
            ['type' => 'paragraph', 'text' => 'To see, correct or delete your information or account, contact us through "Help & support" on your profile.'],
            ['type' => 'heading', 'text' => '7. Changes'],
            ['type' => 'paragraph', 'text' => 'We may update these terms. If something important changes, we will tell you in the app.'],
            ['type' => 'note', 'label' => 'Note', 'text' => 'This is sample text. Have it reviewed by a lawyer before launch.'],
        ];

        DB::table('pages')->insert([
            'slug' => 'terms',
            'title' => json_encode(['am' => 'የአጠቃቀም ውሎች እና የግላዊነት ፖሊሲ', 'en' => 'Terms & Privacy Policy'], JSON_UNESCAPED_UNICODE),
            'content' => json_encode(['am' => $am, 'en' => $en], JSON_UNESCAPED_UNICODE),
            'is_published' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('pages')->where('slug', 'terms')->delete();

        Schema::table('users', function (Blueprint $table) {
            $table->unsignedInteger('hearts_current')->default(5);
            $table->unsignedInteger('hearts_max')->default(5);
        });
    }
};
