<?php

namespace Database\Seeders;

use App\Models\Guide;
use App\Models\Lesson;
use App\Support\ArticleContent;
use Illuminate\Database\Seeder;

/**
 * Starter guide built from the existing wudu lesson, so the Guides library
 * isn't empty on day one. Safe to re-run: it never deletes anything.
 *
 *   php artisan db:seed --class=GuideSeeder
 */
class GuideSeeder extends Seeder
{
    public function run(): void
    {
        $wudu = Lesson::where('slug', 'how-to-make-wudu')->first();

        if (! $wudu || Guide::where('slug', 'how-to-make-wudu')->exists()) {
            return;
        }

        $content = collect(ArticleContent::normalize($wudu->getTranslation('content', 'en')))
            ->reject(fn (array $block) => $block['type'] === 'hero')
            ->values()
            ->all();

        Guide::create([
            'slug' => 'how-to-make-wudu',
            'category' => 'purification',
            'title' => ['en' => 'How to make wudu'],
            'summary' => ['en' => 'The washing before prayer, step by step.'],
            'content' => ['en' => $content],
            'cover_image' => $wudu->cover_image,
            'order' => 1,
            'is_featured' => true,
            'is_published' => true,
        ]);
    }
}
