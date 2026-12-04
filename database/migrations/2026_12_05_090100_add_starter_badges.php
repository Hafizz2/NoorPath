<?php

use App\Models\Badge;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * A starter set of badges (admin → Gamification → Badges), in Amharic and
     * English. Existing badges keep their rule; only a missing Amharic name or
     * description is filled in. The team can edit or delete any of them.
     */
    private const BADGES = [
        ['first-lesson', 'check-circle', 'lessons_completed', 1, 'የመጀመሪያ እርምጃ', 'First step', 'የመጀመሪያ ትምህርትዎን ጨርሰዋል። ማሻአላህ!', 'You finished your first lesson. MashaAllah!'],
        ['ten-lessons', 'award', 'lessons_completed', 10, 'ትጉህ ተማሪ', 'Dedicated learner', '10 ትምህርቶችን ጨርሰዋል።', 'You finished 10 lessons.'],
        ['week-streak', 'flame', 'streak_days', 7, 'የ7 ቀን ተከታታይነት', '7-day streak', 'ለ7 ቀናት ሳያቋርጡ ተምረዋል።', 'You learned 7 days in a row.'],
        ['hundred-points', 'star', 'points_total', 100, 'መቶ ነጥብ', 'Century', '100 ነጥቦችን ሰብስበዋል።', 'You collected 100 points.'],
        ['perfect-quiz', 'target', 'perfect_quizzes', 1, 'ሙሉ ውጤት', 'Perfect score', 'አንድን ፈተና 100% በትክክል መልሰዋል።', 'You answered a whole quiz correctly.'],
        ['ten-quizzes', 'graduation-cap', 'quizzes_passed', 10, 'የፈተና ጀግና', 'Quiz champion', '10 ፈተናዎችን አልፈዋል።', 'You passed 10 quizzes.'],
        ['first-journey', 'map', 'paths_completed', 1, 'የመጀመሪያው ጉዞ ተጠናቀቀ', 'First journey complete', 'የአንድ ጉዞ ሁሉንም ትምህርቶች ጨርሰዋል።', 'You finished every lesson of a journey.'],
        ['month-streak', 'flame', 'streak_days', 30, 'የ30 ቀን ተከታታይነት', '30-day streak', 'ለአንድ ወር ሳያቋርጡ ተምረዋል። ማሻአላህ!', 'A whole month without a break. MashaAllah!'],
        ['good-habits-30', 'square-check', 'checklist_days', 30, 'የ30 ቀን መልካም ልማድ', '30 days of good habits', 'በ30 የተለያዩ ቀናት ዕለታዊ ተግባራትን ፈጽመዋል።', 'You ticked your daily tasks on 30 different days.'],
        ['storyteller', 'message-circle', 'stories_shared', 1, 'ታሪክ አጋሪ', 'Storyteller', 'የመጀመሪያ ታሪክዎን ለሌሎች አጋርተዋል።', 'You shared your first story with others.'],
    ];

    public function up(): void
    {
        // Tests make the badges they need themselves.
        if (app()->runningUnitTests()) {
            return;
        }

        foreach (self::BADGES as [$slug, $icon, $type, $value, $am, $en, $amText, $enText]) {
            $badge = Badge::firstWhere('slug', $slug);

            if (! $badge) {
                Badge::create([
                    'slug' => $slug,
                    'icon' => $icon,
                    'criteria' => ['type' => $type, 'value' => $value],
                    'name' => ['am' => $am, 'en' => $en],
                    'description' => ['am' => $amText, 'en' => $enText],
                ]);

                continue;
            }

            if (blank($badge->getTranslation('name', 'am', false))) {
                $badge->setTranslation('name', 'am', $am);
            }
            if (blank($badge->getTranslation('description', 'am', false))) {
                $badge->setTranslation('description', 'am', $amText);
            }
            if (blank($badge->getTranslation('description', 'en', false))) {
                $badge->setTranslation('description', 'en', $enText);
            }
            $badge->save();
        }
    }

    public function down(): void
    {
        Badge::whereIn('slug', ['perfect-quiz', 'ten-quizzes', 'first-journey', 'month-streak', 'good-habits-30', 'storyteller'])->delete();
    }
};
