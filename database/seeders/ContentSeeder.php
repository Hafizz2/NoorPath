<?php

namespace Database\Seeders;

use App\Models\Badge;
use App\Models\ChecklistItem;
use App\Models\Level;
use App\Models\Path;
use App\Models\Question;
use Illuminate\Database\Seeder;

class ContentSeeder extends Seeder
{
    public function run(): void
    {
        $json = json_decode(file_get_contents(base_path('docs/content-seed.json')), true);

        $pathThemes = [
            'path-00-foundations' => ['icon' => 'book', 'color' => 'emerald'],
            'path-01-faith' => ['icon' => 'moon', 'color' => 'indigo'],
            'path-02-purity' => ['icon' => 'droplet', 'color' => 'sky'],
            'path-03-prayer' => ['icon' => 'building', 'color' => 'violet'],
            'path-04-fasting' => ['icon' => 'sun', 'color' => 'amber'],
            'path-05-zakat' => ['icon' => 'heart', 'color' => 'teal'],
            'path-06-hajj' => ['icon' => 'gem', 'color' => 'rose'],
            'path-07-business' => ['icon' => 'coin', 'color' => 'orange'],
            'path-08-food' => ['icon' => 'plate', 'color' => 'amber'],
            'path-09-clothing' => ['icon' => 'shirt', 'color' => 'fuchsia'],
            'path-10-family' => ['icon' => 'users', 'color' => 'rose'],
            'path-11-character' => ['icon' => 'sparkle', 'color' => 'violet'],
            'path-12-new-life' => ['icon' => 'sun', 'color' => 'sky'],
        ];

        foreach ($json['paths'] as $pathData) {
            $theme = $pathThemes[$pathData['id']] ?? ['icon' => 'book', 'color' => 'sky'];

            $path = Path::create([
                'slug' => $pathData['id'],
                'title' => ['am' => $pathData['title_am'], 'en' => $pathData['title_en'] ?? $pathData['title_am']],
                'icon' => $theme['icon'],
                'color' => $theme['color'],
                'order' => $pathData['order'],
                'is_published' => true,
            ]);

            foreach ($pathData['levels'] as $levelData) {
                $level = Level::create([
                    'path_id' => $path->id,
                    'slug' => $levelData['id'],
                    'title' => ['am' => $levelData['title_am']],
                    'order' => $levelData['order'],
                    'is_published' => true,
                ]);

                foreach ($levelData['lessons'] as $lessonData) {
                    $contentBlocks = array_map(
                        fn ($section) => ['type' => 'text', ...$section],
                        is_array($lessonData['content_am'] ?? null) ? $lessonData['content_am'] : []
                    );

                    $lesson = $level->lessons()->create([
                        'slug' => $lessonData['id'],
                        'title' => ['am' => $lessonData['title_am'], 'en' => $lessonData['title_en'] ?? $lessonData['title_am']],
                        'summary' => ['am' => $lessonData['summary_am'] ?? ''],
                        'content' => ['am' => $contentBlocks],
                        'status' => $lessonData['status'],
                        'points' => $lessonData['points'],
                        'order' => $lessonData['order'],
                        'is_published' => true,
                    ]);

                    // Lesson::booted() auto-creates the quiz row; fill in questions if seeded.
                    foreach ($lessonData['quiz'] ?? [] as $i => $questionData) {
                        Question::create([
                            'quiz_id' => $lesson->quiz->id,
                            'question' => ['am' => $questionData['question_am']],
                            'options' => ['am' => $questionData['options_am']],
                            'correct_index' => $questionData['correct_index'],
                            'explanation' => ['am' => $questionData['explanation_am'] ?? ''],
                            'points' => $questionData['points'] ?? 5,
                            'order' => $i,
                        ]);
                    }
                }
            }
        }

        ChecklistItem::insert([
            ['slug' => 'fajr', 'title' => json_encode(['am' => 'የፈጅር ሰላት', 'en' => 'Fajr prayer']), 'description' => null, 'points' => 5, 'order' => 1, 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['slug' => 'dhuhr', 'title' => json_encode(['am' => 'የዙህር ሰላት', 'en' => 'Dhuhr prayer']), 'description' => null, 'points' => 5, 'order' => 2, 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['slug' => 'asr', 'title' => json_encode(['am' => 'የአስር ሰላት', 'en' => 'Asr prayer']), 'description' => null, 'points' => 5, 'order' => 3, 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['slug' => 'maghrib', 'title' => json_encode(['am' => 'የመግሪብ ሰላት', 'en' => 'Maghrib prayer']), 'description' => null, 'points' => 5, 'order' => 4, 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['slug' => 'isha', 'title' => json_encode(['am' => 'የዒሻ ሰላት', 'en' => 'Isha prayer']), 'description' => null, 'points' => 5, 'order' => 5, 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['slug' => 'quran-reading', 'title' => json_encode(['am' => 'ቁርአን ማንበብ', 'en' => "Qur'an reading"]), 'description' => null, 'points' => 10, 'order' => 6, 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['slug' => 'dhikr', 'title' => json_encode(['am' => 'ዝክር', 'en' => 'Dhikr']), 'description' => null, 'points' => 5, 'order' => 7, 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()],
        ]);

        Badge::insert([
            ['slug' => 'first-lesson', 'name' => json_encode(['am' => 'የመጀመሪያ ትምህርት', 'en' => 'First Lesson']), 'description' => null, 'icon' => 'heroicon-o-book-open', 'criteria' => json_encode(['type' => 'lessons_completed', 'value' => 1]), 'created_at' => now(), 'updated_at' => now()],
            ['slug' => 'ten-lessons', 'name' => json_encode(['am' => 'አስር ትምህርቶች', 'en' => 'Ten Lessons']), 'description' => null, 'icon' => 'heroicon-o-academic-cap', 'criteria' => json_encode(['type' => 'lessons_completed', 'value' => 10]), 'created_at' => now(), 'updated_at' => now()],
            ['slug' => 'week-streak', 'name' => json_encode(['am' => 'የሳምንት ተከታይነት', 'en' => 'Week Streak']), 'description' => null, 'icon' => 'heroicon-o-fire', 'criteria' => json_encode(['type' => 'streak_days', 'value' => 7]), 'created_at' => now(), 'updated_at' => now()],
            ['slug' => 'hundred-points', 'name' => json_encode(['am' => 'መቶ ነጥብ', 'en' => 'Hundred Points']), 'description' => null, 'icon' => 'heroicon-o-star', 'criteria' => json_encode(['type' => 'points_total', 'value' => 100]), 'created_at' => now(), 'updated_at' => now()],
        ]);
    }
}
