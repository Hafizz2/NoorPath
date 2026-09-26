<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\Badge;
use App\Models\ChecklistItem;
use App\Models\CommunityPost;
use App\Models\User;
use App\Support\ContentImporter;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class NoorPathContentSeeder extends Seeder
{
    public function run(): void
    {
        // Curriculum: journeys, lessons and quizzes from database/data/content-seed.json.
        ContentImporter::fromFile(database_path('data/content-seed.json'));

        $this->seedChecklistItems();
        $this->seedBadges();
        $this->seedCommunityPosts();
        $this->seedAnnouncements();
    }

    private function seedChecklistItems(): void
    {
        $prayers = [
            ['fajr', 'Fajr'],
            ['dhuhr', 'Dhuhr'],
            ['asr', 'Asr'],
            ['maghrib', 'Maghrib'],
            ['isha', 'Isha'],
        ];

        foreach ($prayers as $i => [$slug, $name]) {
            ChecklistItem::updateOrCreate(
                ['slug' => $slug],
                [
                    'type' => 'prayer',
                    'icon' => 'moon',
                    'title' => ['en' => $name],
                    'description' => ['en' => null],
                    'points' => 5,
                    'order' => $i + 1,
                    'is_active' => true,
                    'is_custom' => false,
                    'user_id' => null,
                ]
            );
        }

        $habits = [
            ['quran-reading', "Read one page of the Qur'an", 'Arabic or translation — both count'],
            ['morning-adhkar', 'Morning adhkar', 'After Fajr · about 5 minutes'],
            ['evening-adhkar', 'Evening adhkar', 'After Asr · about 5 minutes'],
            ['learn-a-lesson', 'Learn one lesson', 'Keep your journey moving'],
            ['sadaqah', 'Give sadaqah', 'Any amount — even a smile counts'],
            ['dua-for-someone', 'Make dua for someone', 'Family, a friend, or the ummah'],
        ];

        foreach ($habits as $i => [$slug, $title, $sub]) {
            ChecklistItem::updateOrCreate(
                ['slug' => $slug],
                [
                    'type' => 'habit',
                    'icon' => 'star',
                    'title' => ['en' => $title],
                    'description' => ['en' => $sub],
                    'points' => 5,
                    'order' => 10 + $i,
                    'is_active' => true,
                    'is_custom' => false,
                    'user_id' => null,
                ]
            );
        }

        // Superseded by the two dedicated adhkar habits above.
        ChecklistItem::where('slug', 'dhikr')->update(['is_active' => false]);
    }

    private function seedBadges(): void
    {
        $badges = [
            ['slug' => 'first-lesson', 'name' => 'First step', 'description' => 'Complete your first lesson.', 'icon' => 'check-circle'],
            ['slug' => 'ten-lessons', 'name' => 'Dedicated learner', 'description' => 'Complete ten lessons.', 'icon' => 'award'],
            ['slug' => 'week-streak', 'name' => '7-day streak', 'description' => 'Learn something seven days in a row.', 'icon' => 'flame'],
            ['slug' => 'hundred-points', 'name' => 'Century', 'description' => 'Earn 100 XP.', 'icon' => 'star'],
        ];

        foreach ($badges as $badge) {
            Badge::where('slug', $badge['slug'])->update([
                'name' => ['en' => $badge['name']],
                'description' => ['en' => $badge['description']],
                'icon' => $badge['icon'],
            ]);
        }
    }

    private function seedCommunityPosts(): void
    {
        $authors = [
            ['name' => 'Amina K.', 'email' => 'amina.demo@noorpath.app', 'since' => '2025-03-10'],
            ['name' => 'Daniel Y.', 'email' => 'daniel.demo@noorpath.app', 'since' => '2026-01-05'],
            ['name' => 'Sara M.', 'email' => 'sara.demo@noorpath.app', 'since' => '2024-11-20'],
        ];

        $users = [];
        foreach ($authors as $author) {
            $users[] = User::updateOrCreate(
                ['email' => $author['email']],
                [
                    'name' => $author['name'],
                    'password' => Hash::make(str()->random(32)),
                    'role' => 'user',
                    'locale' => config('cms.default_locale'),
                    'muslim_since' => $author['since'],
                ]
            );
        }

        $posts = [
            [
                'user' => $users[0],
                'tag' => 'Milestone',
                'body' => 'Prayed my first full Fajr today without looking at my notes. Alhamdulillah — the wudu lesson finally clicked.',
                'image' => null,
            ],
            [
                'user' => $users[1],
                'tag' => 'Question',
                'body' => 'My first Ramadan is coming and I am a little nervous about fasting at work. Any tips from those who have done it?',
                'image' => 'images/noor/ramadan.svg',
            ],
            [
                'user' => $users[2],
                'tag' => 'My story',
                'body' => "Went to Jumu'ah for the first time. The sisters welcomed me like family and showed me where to stand.",
                'image' => 'images/noor/salah.svg',
            ],
        ];

        foreach ($posts as $post) {
            CommunityPost::updateOrCreate(
                ['user_id' => $post['user']->id, 'body' => $post['body']],
                [
                    'tag' => $post['tag'],
                    'image' => $post['image'],
                    'status' => 'approved',
                ]
            );
        }
    }

    private function seedAnnouncements(): void
    {
        $items = [
            [
                'title' => 'Welcome to Noor Path',
                'body' => "We're glad you're here. Work through New Muslim Journey at your own pace — every lesson, dua, and quiz is designed to meet you exactly where you are.",
                'image' => 'images/noor/faith.svg',
            ],
            [
                'title' => 'How to pray is coming soon',
                'body' => 'A full course on the five daily prayers is in the works, building on everything you learn in New Muslim Journey. Keep your streak going!',
                'image' => 'images/noor/salah.svg',
            ],
            [
                'title' => 'Community guidelines',
                'body' => 'Be kind, be patient, and remember everyone here is on their own journey. Questions are always welcome — there are no bad ones.',
                'image' => 'images/noor/quran.svg',
            ],
        ];

        foreach ($items as $i => $item) {
            Announcement::updateOrCreate(
                ['title->en' => $item['title']],
                [
                    'title' => ['en' => $item['title']],
                    'image' => $item['image'],
                    'body' => ['en' => $item['body']],
                    'is_published' => true,
                    'published_at' => now()->subDays(count($items) - $i),
                ]
            );
        }
    }
}
