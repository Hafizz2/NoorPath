<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\Badge;
use App\Models\ChecklistItem;
use App\Models\CommunityPost;
use App\Models\Lesson;
use App\Models\Level;
use App\Models\Path;
use App\Models\Question;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class NoorPathContentSeeder extends Seeder
{
    public function run(): void
    {
        // Wipe the previous scaffold curriculum — cascades to levels/lessons/quizzes/questions.
        Path::query()->delete();

        // Noor Path is English-only; older accounts may still carry the
        // previous app's 'am' locale, which would otherwise force Amharic
        // translations back on for any content that still has that key.
        User::query()->update(['locale' => 'en']);

        $this->seedPrimaryPath();
        $this->seedSecondaryPaths();
        $this->seedChecklistItems();
        $this->seedBadges();
        $this->seedCommunityPosts();
        $this->seedAnnouncements();
    }

    private function seedPrimaryPath(): void
    {
        $path = Path::create([
            'slug' => 'new-muslim-journey',
            'title' => ['en' => 'New Muslim Journey'],
            'description' => ['en' => 'The essentials every new Muslim needs: faith, purification, and your first prayer.'],
            'cover_image' => 'images/noor/faith.svg',
            'icon' => 'moon',
            'color' => 'emerald',
            'order' => 1,
            'is_published' => true,
        ]);

        $chapters = [
            [
                'slug' => 'faith-foundations',
                'title' => 'Faith foundations',
                'lessons' => [
                    $this->lessonShahada(),
                    $this->lessonTawhid(),
                    $this->lessonPillarsOfIman(),
                    $this->lessonFivePillars(),
                ],
            ],
            [
                'slug' => 'purification',
                'title' => 'Purification',
                'lessons' => [
                    $this->lessonTaharah(),
                    $this->lessonWudu(),
                    $this->lessonWhatBreaksWudu(),
                    $this->lessonGhusl(),
                ],
            ],
            [
                'slug' => 'your-first-prayer',
                'title' => 'Your first prayer',
                'lessons' => [
                    $this->lessonPrayerTimes(),
                    $this->lessonBonusChest(),
                    $this->lessonStepsOfSalah(),
                    $this->lessonPrayFajr(),
                ],
            ],
        ];

        foreach ($chapters as $ci => $chapter) {
            $level = Level::create([
                'path_id' => $path->id,
                'slug' => $chapter['slug'],
                'title' => ['en' => $chapter['title']],
                'order' => $ci + 1,
                'is_published' => true,
            ]);

            foreach ($chapter['lessons'] as $li => $lessonData) {
                $lesson = Lesson::create([
                    'level_id' => $level->id,
                    'slug' => $lessonData['slug'],
                    'title' => ['en' => $lessonData['title']],
                    'summary' => ['en' => $lessonData['summary']],
                    'cover_image' => $lessonData['cover_image'] ?? 'images/noor/faith.svg',
                    'content' => ['en' => $lessonData['content']],
                    'status' => 'ready',
                    'node_type' => $lessonData['node_type'] ?? 'lesson',
                    'points' => $lessonData['points'] ?? 20,
                    'order' => $li + 1,
                    'is_published' => true,
                ]);

                // Lesson::booted() already creates an empty quiz; fill it in.
                $quiz = $lesson->quiz;
                $quiz->update(['pass_percent' => 60]);

                foreach ($lessonData['questions'] as $qi => $q) {
                    Question::create([
                        'quiz_id' => $quiz->id,
                        'question' => ['en' => $q['question']],
                        'options' => ['en' => $q['options']],
                        'image' => $q['image'] ?? null,
                        'note_text' => $q['note_text'] ?? null,
                        'note_citation' => $q['note_citation'] ?? null,
                        'correct_index' => $q['correct_index'],
                        'explanation' => ['en' => $q['explanation']],
                        'points' => 10,
                        'order' => $qi + 1,
                    ]);
                }
            }
        }
    }

    private function seedSecondaryPaths(): void
    {
        $stubs = [
            ['slug' => 'how-to-pray', 'title' => 'How to pray', 'icon' => 'building', 'color' => 'sky', 'image' => 'salah', 'count' => 14],
            ['slug' => 'quran-for-beginners', 'title' => "Qur'an for beginners", 'icon' => 'book', 'color' => 'violet', 'image' => 'quran', 'count' => 20],
            ['slug' => 'ramadan-fasting', 'title' => 'Ramadan & fasting', 'icon' => 'moon', 'color' => 'amber', 'image' => 'ramadan', 'count' => 10],
        ];

        foreach ($stubs as $order => $stub) {
            $path = Path::create([
                'slug' => $stub['slug'],
                'title' => ['en' => $stub['title']],
                'description' => ['en' => 'Coming soon.'],
                'cover_image' => 'images/noor/'.$stub['image'].'.svg',
                'icon' => $stub['icon'],
                'color' => $stub['color'],
                'order' => $order + 2,
                'is_published' => true,
            ]);

            $level = Level::create([
                'path_id' => $path->id,
                'slug' => 'chapter-1',
                'title' => ['en' => 'Chapter 1'],
                'order' => 1,
                'is_published' => true,
            ]);

            for ($i = 1; $i <= $stub['count']; $i++) {
                Lesson::create([
                    'level_id' => $level->id,
                    'slug' => $stub['slug'].'-lesson-'.$i,
                    'title' => ['en' => $stub['title'].' — lesson '.$i],
                    'summary' => ['en' => 'This lesson is being written.'],
                    'content' => ['en' => [
                        ['type' => 'paragraph', 'lead' => true, 'text' => 'This lesson is coming soon. Check back after finishing New Muslim Journey.'],
                    ]],
                    'status' => 'skeleton',
                    'points' => 15,
                    'order' => $i,
                    'is_published' => true,
                ]);
            }
        }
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
                    'locale' => 'en',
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

    // ---- Chapter 1 · Faith foundations -------------------------------------------------

    private function lessonShahada(): array
    {
        return [
            'slug' => 'the-shahada',
            'title' => 'The Shahada',
            'summary' => 'The declaration of faith that opens the door to Islam.',
            'points' => 20,
            'content' => [
                ['type' => 'hero', 'eyebrow' => 'Faith foundations · Level 1', 'title' => 'The Shahada', 'read_time' => '4 min read', 'has_video' => false, 'steps' => 0],
                ['type' => 'paragraph', 'lead' => true, 'text' => 'The Shahada is the testimony of faith — the first of the five pillars of Islam, and the sentence that makes someone a Muslim.'],
                ['type' => 'arabic', 'arabic' => 'أَشْهَدُ أَنْ لَا إِلٰهَ إِلَّا اللّٰهُ وَأَشْهَدُ أَنَّ مُحَمَّدًا رَسُولُ اللّٰهِ', 'transliteration' => "Ash-hadu an la ilaha illallah, wa ash-hadu anna Muhammadan rasulullah.", 'translation' => 'I bear witness that there is no god but Allah, and I bear witness that Muhammad is the Messenger of Allah.', 'citation' => null],
                ['type' => 'heading', 'text' => 'Two simple truths'],
                ['type' => 'paragraph', 'text' => 'The Shahada holds two truths together. The first is Tawhid: Allah alone deserves worship, with no partner. The second is that Muhammad ﷺ is His final messenger, sent to remind humanity of that truth.'],
                ['type' => 'paragraph', 'text' => 'Saying it once, sincerely, with understanding and belief, is all that is required to enter Islam. Everything else you will learn builds on this one sentence.'],
                ['type' => 'note', 'label' => 'Good to know', 'text' => 'You do not need to say the Shahada in Arabic to become Muslim, though most Muslims learn the Arabic words too. What matters is believing it with your heart.'],
                ['type' => 'next', 'title' => 'Tawhid'],
            ],
            'questions' => [
                [
                    'question' => 'What does the Shahada testify?',
                    'options' => ['That Allah alone deserves worship and Muhammad ﷺ is His messenger', 'That prayer must be performed five times a day', 'That fasting is required in Ramadan', 'That charity purifies wealth'],
                    'correct_index' => 0,
                    'explanation' => 'The Shahada is the testimony of Tawhid and the messengership of Muhammad ﷺ — the foundation everything else is built on.',
                ],
                [
                    'question' => 'How many times must the Shahada be said to enter Islam?',
                    'options' => ['Five times a day', 'Once, sincerely, with belief', 'Only during Ramadan', 'Only in Arabic, repeated three times'],
                    'correct_index' => 1,
                    'explanation' => 'A single sincere declaration, understood and believed, is what makes someone Muslim.',
                ],
            ],
        ];
    }

    private function lessonTawhid(): array
    {
        return [
            'slug' => 'tawhid',
            'title' => 'Tawhid',
            'summary' => 'The oneness of Allah — the center of Islamic belief.',
            'points' => 20,
            'content' => [
                ['type' => 'hero', 'eyebrow' => 'Faith foundations · Level 2', 'title' => 'Tawhid', 'read_time' => '4 min read', 'has_video' => false, 'steps' => 0],
                ['type' => 'paragraph', 'lead' => true, 'text' => 'Tawhid means recognizing Allah as absolutely one — one in His being, one in His actions, and the only one worthy of worship.'],
                ['type' => 'quote', 'text' => 'Say, He is Allah, the One. Allah, the Eternal Refuge. He neither begets nor is born, nor is there to Him any equivalent.', 'citation' => "Qur'an · Al-Ikhlas 112:1-4 (translation of the meaning)"],
                ['type' => 'heading', 'text' => 'Why it matters'],
                ['type' => 'paragraph', 'text' => 'Tawhid frees the heart. When you worship Allah alone, you are not chasing the approval of people, wealth, or status — you are anchored to one unchanging source of guidance and mercy.'],
                ['type' => 'list', 'items' => [
                    ['bold' => 'Lordship (Rububiyyah).', 'text' => 'Allah alone created, sustains, and controls everything that exists.'],
                    ['bold' => 'Worship (Uluhiyyah).', 'text' => 'Only Allah deserves acts of worship — prayer, fasting, supplication, and reliance.'],
                    ['bold' => 'Names and attributes.', 'text' => 'Allah describes Himself in the Qur\'an with names like Ar-Rahman (the Merciful) and Al-Khaliq (the Creator), unlike anything created.'],
                ]],
                ['type' => 'next', 'title' => 'Pillars of Iman'],
            ],
            'questions' => [
                [
                    'question' => 'What does Tawhid mean?',
                    'options' => ['The five daily prayers', 'The oneness of Allah', 'The pilgrimage to Makkah', 'The fasting month'],
                    'correct_index' => 1,
                    'explanation' => "Tawhid is the belief in Allah's absolute oneness — in His lordship, His right to worship, and His names and attributes.",
                ],
                [
                    'question' => 'Which surah of the Qur\'an is dedicated entirely to Tawhid?',
                    'options' => ['Al-Fatihah', 'Al-Baqarah', 'Al-Ikhlas', 'Al-Kahf'],
                    'correct_index' => 2,
                    'explanation' => "Surah Al-Ikhlas (112) is a short, concentrated statement of Allah's oneness.",
                ],
            ],
        ];
    }

    private function lessonPillarsOfIman(): array
    {
        return [
            'slug' => 'pillars-of-iman',
            'title' => 'Pillars of Iman',
            'summary' => 'The six articles of faith every Muslim believes in.',
            'points' => 20,
            'content' => [
                ['type' => 'hero', 'eyebrow' => 'Faith foundations · Level 3', 'title' => 'Pillars of Iman', 'read_time' => '5 min read', 'has_video' => false, 'steps' => 0],
                ['type' => 'paragraph', 'lead' => true, 'text' => 'Iman (faith) rests on six pillars — six things every Muslim believes in, named together in a well-known hadith.'],
                ['type' => 'list', 'items' => [
                    ['bold' => 'Belief in Allah.', 'text' => 'The one true God, without partner or equal.'],
                    ['bold' => 'Belief in His angels.', 'text' => 'Unseen beings created from light who carry out Allah\'s commands.'],
                    ['bold' => 'Belief in His books.', 'text' => 'Including the Qur\'an, the final and unaltered revelation.'],
                    ['bold' => 'Belief in His messengers.', 'text' => 'From Adam to Muhammad ﷺ, sent to guide every nation.'],
                    ['bold' => 'Belief in the Last Day.', 'text' => 'Resurrection, judgement, and eternal life.'],
                    ['bold' => 'Belief in divine decree.', 'text' => 'That everything happens by Allah\'s knowledge and permission, good and difficult alike.'],
                ]],
                ['type' => 'note', 'label' => 'Good to know', 'text' => 'You do not need to memorize this list on day one. It becomes familiar naturally as you keep learning.'],
                ['type' => 'next', 'title' => 'Five pillars'],
            ],
            'questions' => [
                [
                    'question' => 'How many pillars of Iman are there?',
                    'options' => ['Five', 'Six', 'Seven', 'Three'],
                    'correct_index' => 1,
                    'explanation' => 'There are six pillars of faith: Allah, the angels, the books, the messengers, the Last Day, and divine decree.',
                ],
                [
                    'question' => 'Which of these is one of the six pillars of Iman?',
                    'options' => ['Belief in the angels', 'Fasting in Ramadan', 'The pilgrimage to Makkah', 'Giving zakat'],
                    'correct_index' => 0,
                    'explanation' => "Fasting, pilgrimage, and zakat are pillars of Islam (actions), not pillars of Iman (belief).",
                ],
            ],
        ];
    }

    private function lessonFivePillars(): array
    {
        return [
            'slug' => 'five-pillars',
            'title' => 'Five pillars',
            'summary' => 'The five pillars of Islam — the framework of Muslim practice.',
            'points' => 20,
            'content' => [
                ['type' => 'hero', 'eyebrow' => 'Faith foundations · Level 4', 'title' => 'Five pillars', 'read_time' => '5 min read', 'has_video' => false, 'steps' => 0],
                ['type' => 'paragraph', 'lead' => true, 'text' => 'If Iman is what you believe, the five pillars are what you do. They are the actions that hold a Muslim\'s practice together.'],
                ['type' => 'list', 'items' => [
                    ['bold' => 'Shahada.', 'text' => 'Testifying that there is no god but Allah and Muhammad ﷺ is His messenger.'],
                    ['bold' => 'Salah.', 'text' => 'Five daily prayers, at set times, facing the Kaaba.'],
                    ['bold' => 'Zakat.', 'text' => 'A yearly portion of savings given to those in need.'],
                    ['bold' => 'Sawm.', 'text' => 'Fasting from dawn to sunset during the month of Ramadan.'],
                    ['bold' => 'Hajj.', 'text' => 'Pilgrimage to Makkah once in a lifetime, for those who are able.'],
                ]],
                ['type' => 'heading', 'text' => 'Where to start'],
                ['type' => 'paragraph', 'text' => 'You have already taken the first pillar. The next chapters focus on the second — learning to purify yourself and pray, since salah is the pillar you will practice every single day.'],
                ['type' => 'next', 'title' => 'Taharah'],
            ],
            'questions' => [
                [
                    'question' => 'Which pillar involves giving a yearly portion of savings to those in need?',
                    'options' => ['Salah', 'Zakat', 'Sawm', 'Hajj'],
                    'correct_index' => 1,
                    'explanation' => 'Zakat is obligatory charity — a fixed share of savings given once a year to those who qualify to receive it.',
                ],
                [
                    'question' => 'How many times a day is salah prayed?',
                    'options' => ['Three', 'Four', 'Five', 'Seven'],
                    'correct_index' => 2,
                    'explanation' => 'Muslims pray five times a day: Fajr, Dhuhr, Asr, Maghrib, and Isha.',
                ],
            ],
        ];
    }

    // ---- Chapter 2 · Purification -----------------------------------------------------

    private function lessonTaharah(): array
    {
        return [
            'slug' => 'taharah',
            'title' => 'Taharah',
            'summary' => 'Why purity matters before you stand in prayer.',
            'points' => 20,
            'content' => [
                ['type' => 'hero', 'eyebrow' => 'Purification · Level 5', 'title' => 'Taharah', 'read_time' => '4 min read', 'has_video' => false, 'steps' => 0],
                ['type' => 'paragraph', 'lead' => true, 'text' => "Taharah means purity — of the body, clothes, and place of prayer. It's the state Islam asks you to be in before you stand before Allah."],
                ['type' => 'heading', 'text' => 'Two kinds of purification'],
                ['type' => 'paragraph', 'text' => 'Wudu (ablution) removes minor impurity and is needed before every prayer. Ghusl (a full-body wash) removes major impurity, needed after things like intimacy or the end of a menstrual cycle.'],
                ['type' => 'note', 'label' => 'Good to know', 'text' => "You'll learn both step by step in the next two lessons — wudu is quick and becomes second nature fast."],
                ['type' => 'next', 'title' => 'How to make wudu'],
            ],
            'questions' => [
                [
                    'question' => 'What does taharah mean?',
                    'options' => ['Purity', 'Prayer time', 'Charity', 'Intention'],
                    'correct_index' => 0,
                    'explanation' => 'Taharah is the Arabic word for ritual and physical purity.',
                ],
                [
                    'question' => 'Which purification removes minor impurity before each prayer?',
                    'options' => ['Ghusl', 'Wudu', 'Tayammum only', 'Sawm'],
                    'correct_index' => 1,
                    'explanation' => 'Wudu is the everyday ablution performed before salah.',
                ],
            ],
        ];
    }

    private function lessonWudu(): array
    {
        return [
            'slug' => 'how-to-make-wudu',
            'title' => 'How to make wudu',
            'summary' => 'The nine steps of ablution, in order.',
            'cover_image' => 'images/noor/faith.svg',
            'points' => 25,
            'content' => [
                ['type' => 'hero', 'eyebrow' => 'Purification · Level 6', 'title' => 'How to make wudu', 'read_time' => '8 min read', 'has_video' => true, 'steps' => 9],
                ['type' => 'paragraph', 'lead' => true, 'text' => 'Wudu is the washing a Muslim does before prayer. It takes only a few minutes, and once you have learned it, it becomes one of the most peaceful parts of your day.'],
                ['type' => 'paragraph', 'text' => "You need wudu before you pray salah and, according to most scholars, before you touch the Qur'an. Allah describes it directly in the Qur'an:"],
                ['type' => 'quote', 'text' => 'O you who have believed, when you rise to prayer, wash your faces and your forearms to the elbows, wipe over your heads, and wash your feet to the ankles.', 'citation' => "Qur'an · Al-Ma'idah 5:6 (translation of the meaning)"],
                ['type' => 'heading', 'text' => 'Before you begin'],
                ['type' => 'paragraph', 'text' => 'Find clean water and a clean place. A sink at home, work or the masjid is perfect. Roll your sleeves up past the elbows and take off your socks.'],
                ['type' => 'paragraph', 'text' => "Go in order and keep it flowing. Finish each part before moving on, and don't leave long pauses between steps."],
                ['type' => 'video', 'poster' => 'images/noor/wudu.svg', 'duration' => '4:32', 'caption' => 'Video · A full demonstration of wudu, step by step, in real time.'],
                ['type' => 'heading', 'text' => 'The nine steps'],
                ['type' => 'step', 'number' => 1, 'title' => 'Make your intention', 'badge' => 'ONCE', 'text' => 'Intend in your heart that you are making wudu for the sake of Allah. The intention doesn\'t need to be said out loud. Then say "Bismillah" — in the name of Allah.'],
                ['type' => 'step', 'number' => 2, 'title' => 'Wash your hands', 'badge' => '3 TIMES', 'text' => 'Wash both hands up to the wrists, starting with the right. Run water between your fingers so no part stays dry.'],
                ['type' => 'step', 'number' => 3, 'title' => 'Rinse your mouth', 'badge' => '3 TIMES', 'text' => 'Scoop water into your mouth with your right hand, swirl it around, and spit it out.'],
                ['type' => 'divider'],
                ['type' => 'step', 'number' => 4, 'title' => 'Rinse your nose', 'badge' => '3 TIMES', 'text' => 'Gently sniff water into your nose with your right hand, then blow it out using your left.'],
                ['type' => 'step', 'number' => 5, 'title' => 'Wash your face', 'badge' => '3 TIMES', 'text' => 'Wash from the hairline down to the chin, and from one ear to the other.'],
                ['type' => 'step', 'number' => 6, 'title' => 'Wash your arms', 'badge' => '3 TIMES', 'text' => 'Right arm first: wash from the fingertips up to and including the elbow. Then do the same with the left.'],
                ['type' => 'image', 'url' => 'images/noor/salah.svg', 'caption' => 'Wudu prepares you to stand before Allah in prayer.'],
                ['type' => 'step', 'number' => 7, 'title' => 'Wipe your head', 'badge' => 'ONCE', 'text' => 'With wet hands, wipe from the front of your head to the back, then bring your hands forward again.'],
                ['type' => 'step', 'number' => 8, 'title' => 'Wipe your ears', 'badge' => 'ONCE', 'text' => 'Using the same wet hands, wipe the inside of your ears with your index fingers and the back with your thumbs.'],
                ['type' => 'step', 'number' => 9, 'title' => 'Wash your feet', 'badge' => '3 TIMES', 'text' => 'Right foot first, up to and including the ankles. Wash between the toes and make sure the heels are wet.'],
                ['type' => 'note', 'label' => 'Good to know', 'text' => 'Doing each step once is enough for valid wudu. Washing three times follows the Sunnah — the way the Prophet ﷺ usually did it.'],
                ['type' => 'heading', 'text' => 'After you finish'],
                ['type' => 'paragraph', 'text' => 'Then say the words of the shahada. The Prophet ﷺ said that whoever says this after a complete wudu, the eight gates of Paradise are opened for them.'],
                ['type' => 'arabic', 'arabic' => 'أَشْهَدُ أَنْ لَا إِلٰهَ إِلَّا اللّٰهُ وَحْدَهُ لَا شَرِيكَ لَهُ، وَأَشْهَدُ أَنَّ مُحَمَّدًا عَبْدُهُ وَرَسُولُهُ', 'transliteration' => "Ash-hadu an la ilaha illallahu wahdahu la sharika lahu, wa ash-hadu anna Muhammadan 'abduhu wa rasuluh.", 'translation' => 'I bear witness that there is no god but Allah alone, with no partner, and I bear witness that Muhammad is His servant and Messenger.', 'citation' => 'Sahih Muslim 234'],
                ['type' => 'heading', 'text' => 'Common beginner mistakes'],
                ['type' => 'list', 'items' => [
                    ['bold' => 'Stopping short of the elbows or ankles.', 'text' => 'They are part of the wash, not the edge of it.'],
                    ['bold' => 'Leaving dry spots.', 'text' => 'The Prophet ﷺ warned people whose heels stayed dry: "Woe to the heels from the Fire." (Sahih al-Bukhari 60)'],
                    ['bold' => 'Using too much water.', 'text' => 'Wudu needs only a little. Turn the tap down.'],
                ]],
                ['type' => 'next', 'title' => 'What breaks wudu'],
            ],
            'questions' => [
                [
                    'question' => 'How many steps are in wudu?',
                    'options' => ['Five', 'Seven', 'Nine', 'Twelve'],
                    'correct_index' => 2,
                    'explanation' => 'Wudu has nine steps, from intention through to washing the feet.',
                ],
                [
                    'question' => 'How many times should each wudu step be done, following the Sunnah?',
                    'options' => ['Once', 'Twice', 'Three times', 'Five times'],
                    'correct_index' => 2,
                    'explanation' => "Once is enough for valid wudu, but three times follows the Prophet's ﷺ usual practice.",
                ],
                [
                    'question' => 'What is wiped only once, not washed three times?',
                    'options' => ['The hands', 'The head', 'The face', 'The feet'],
                    'correct_index' => 1,
                    'explanation' => 'The head (and ears) are wiped once with wet hands, unlike the washed parts of wudu.',
                ],
            ],
        ];
    }

    private function lessonWhatBreaksWudu(): array
    {
        return [
            'slug' => 'what-breaks-wudu',
            'title' => 'What breaks wudu',
            'summary' => "Knowing when your wudu is still valid, and when it isn't.",
            'cover_image' => 'images/noor/wudu.svg',
            'points' => 20,
            'content' => [
                ['type' => 'hero', 'eyebrow' => 'Purification · Level 7', 'title' => 'What breaks wudu', 'read_time' => '3 min read', 'has_video' => false, 'steps' => 0],
                ['type' => 'paragraph', 'lead' => true, 'text' => 'Wudu stays valid until something breaks it. Knowing what does — and what does not — saves you from unnecessary doubt.'],
                ['type' => 'quote', 'text' => 'No prayer is accepted without purification.', 'citation' => 'Sahih Muslim 224'],
                ['type' => 'heading', 'text' => 'What breaks wudu'],
                ['type' => 'list', 'items' => [
                    ['bold' => 'Using the toilet.', 'text' => 'Passing urine, stool, or gas.'],
                    ['bold' => 'Deep sleep.', 'text' => 'Sleeping in a way that you lose awareness of your body.'],
                    ['bold' => 'Loss of consciousness.', 'text' => 'Fainting, or intoxication.'],
                    ['bold' => 'Sexual discharge.', 'text' => "Anything that would also require ghusl."],
                ]],
                ['type' => 'heading', 'text' => "What doesn't break wudu"],
                ['type' => 'paragraph', 'text' => 'Everyday things like drinking water, walking, talking, eating a normal meal, or touching your spouse do not break wudu according to the view most scholars follow.'],
                ['type' => 'note', 'label' => 'Good to know', 'text' => "If you're unsure whether you still have wudu, the safe default is to assume you do — don't let doubt interrupt your worship."],
                ['type' => 'next', 'title' => 'Ghusl'],
            ],
            'questions' => [
                [
                    'question' => 'Which of these breaks your wudu?',
                    'options' => ['Using the toilet', 'Drinking water', 'Walking outside', 'Reading a book'],
                    'correct_index' => 0,
                    'note_text' => 'No prayer is accepted without purification.',
                    'note_citation' => 'Sahih Muslim 224',
                    'image' => 'images/noor/wudu.svg',
                    'explanation' => 'Using the toilet breaks wudu. Drinking water, walking, and reading do not.',
                ],
                [
                    'question' => 'Does deep sleep affect your wudu?',
                    'options' => ['No, sleep never breaks wudu', 'Yes, if you lose awareness of your body', 'Only sleep at night counts', 'Only sleep after Isha counts'],
                    'correct_index' => 1,
                    'explanation' => 'Deep sleep where you lose awareness of your surroundings breaks wudu; a brief doze while sitting upright generally does not.',
                ],
                [
                    'question' => "If you're unsure whether your wudu is still valid, what should you do?",
                    'options' => ['Always assume it broke and redo it', 'Assume it is still valid unless you are certain otherwise', 'Skip the prayer', 'Ask a stranger'],
                    'correct_index' => 1,
                    'explanation' => 'Islamic teaching favors certainty over doubt: assume your wudu is valid unless you are sure something broke it.',
                ],
            ],
        ];
    }

    private function lessonGhusl(): array
    {
        return [
            'slug' => 'ghusl',
            'title' => 'Ghusl',
            'summary' => 'The full-body ritual wash, and when it is required.',
            'points' => 20,
            'content' => [
                ['type' => 'hero', 'eyebrow' => 'Purification · Level 8', 'title' => 'Ghusl', 'read_time' => '4 min read', 'has_video' => false, 'steps' => 0],
                ['type' => 'paragraph', 'lead' => true, 'text' => 'Ghusl is a complete ritual wash of the whole body — a deeper purification than wudu, required after major impurity.'],
                ['type' => 'heading', 'text' => 'When ghusl is required'],
                ['type' => 'list', 'items' => [
                    ['bold' => 'After intimacy.', 'text' => 'Between spouses.'],
                    ['bold' => 'After the menstrual cycle ends.', 'text' => 'For women, once bleeding has fully stopped.'],
                    ['bold' => 'After postnatal bleeding ends.', 'text' => 'Following childbirth.'],
                    ['bold' => 'Upon accepting Islam.', 'text' => 'Many scholars recommend a ghusl when someone becomes Muslim.'],
                ]],
                ['type' => 'heading', 'text' => 'How it is done'],
                ['type' => 'paragraph', 'text' => "Make the intention, say Bismillah, wash your hands, then your private area, then perform wudu. Pour water over your head three times letting it reach the scalp, then wash your whole body, starting with the right side."],
                ['type' => 'note', 'label' => 'Good to know', 'text' => "Ghusl doesn't need to be complicated — the goal is simply making sure water reaches every part of your body, including under your hair."],
                ['type' => 'next', 'title' => 'Prayer times'],
            ],
            'questions' => [
                [
                    'question' => 'What is ghusl?',
                    'options' => ['A short wash of the hands only', 'A full-body ritual wash', 'A prayer said before sleep', 'A form of charity'],
                    'correct_index' => 1,
                    'explanation' => 'Ghusl is a complete ritual wash of the entire body, required after major impurity.',
                ],
                [
                    'question' => 'Which of these requires ghusl?',
                    'options' => ['Drinking water', 'The end of a menstrual cycle', 'Touching a wall', 'Reading a book'],
                    'correct_index' => 1,
                    'explanation' => 'The end of a menstrual or postnatal bleeding cycle requires ghusl before resuming prayer.',
                ],
            ],
        ];
    }

    // ---- Chapter 3 · Your first prayer -------------------------------------------------

    private function lessonPrayerTimes(): array
    {
        return [
            'slug' => 'prayer-times',
            'title' => 'Prayer times',
            'summary' => 'The five daily prayers and when each one falls.',
            'cover_image' => 'images/noor/salah.svg',
            'points' => 20,
            'content' => [
                ['type' => 'hero', 'eyebrow' => 'Your first prayer · Level 9', 'title' => 'Prayer times', 'read_time' => '4 min read', 'has_video' => false, 'steps' => 0],
                ['type' => 'paragraph', 'lead' => true, 'text' => 'Salah is anchored to the movement of the sun — five windows spread across the day and night, each with its own name.'],
                ['type' => 'list', 'items' => [
                    ['bold' => 'Fajr.', 'text' => 'Dawn, before sunrise.'],
                    ['bold' => 'Dhuhr.', 'text' => 'Just after the sun passes its highest point.'],
                    ['bold' => 'Asr.', 'text' => 'Mid-afternoon.'],
                    ['bold' => 'Maghrib.', 'text' => 'Just after sunset.'],
                    ['bold' => 'Isha.', 'text' => 'Night, once the last light has faded.'],
                ]],
                ['type' => 'note', 'label' => 'Good to know', 'text' => 'A prayer app or the Noor Path Daily tab can show you exact times for your location — you do not need to calculate them yourself.'],
                ['type' => 'next', 'title' => 'Steps of salah'],
            ],
            'questions' => [
                [
                    'question' => 'Which prayer is at dawn, before sunrise?',
                    'options' => ['Dhuhr', 'Asr', 'Fajr', 'Isha'],
                    'correct_index' => 2,
                    'explanation' => 'Fajr is the dawn prayer, prayed before the sun rises.',
                ],
                [
                    'question' => 'Which prayer comes right after sunset?',
                    'options' => ['Maghrib', 'Dhuhr', 'Fajr', 'Asr'],
                    'correct_index' => 0,
                    'explanation' => 'Maghrib is prayed shortly after the sun sets.',
                ],
            ],
        ];
    }

    private function lessonBonusChest(): array
    {
        return [
            'slug' => 'wudu-review-chest',
            'title' => 'Bonus chest',
            'summary' => 'A quick review before you learn to pray.',
            'node_type' => 'chest',
            'points' => 15,
            'content' => [
                ['type' => 'hero', 'eyebrow' => 'Your first prayer · Bonus', 'title' => 'Bonus chest', 'read_time' => '2 min read', 'has_video' => false, 'steps' => 0],
                ['type' => 'paragraph', 'lead' => true, 'text' => "A short bonus round — answer these to review purification before you learn the steps of salah."],
                ['type' => 'next', 'title' => 'Steps of salah'],
            ],
            'questions' => [
                [
                    'question' => 'How many steps make up wudu?',
                    'options' => ['Nine', 'Four', 'Twelve', 'Six'],
                    'correct_index' => 0,
                    'explanation' => 'Wudu has nine steps, from intention to washing the feet.',
                ],
                [
                    'question' => 'What is required after the end of a menstrual cycle?',
                    'options' => ['Wudu only', 'Ghusl', 'Tayammum only', 'Nothing extra'],
                    'correct_index' => 1,
                    'explanation' => 'A full ghusl is required after the end of a menstrual cycle.',
                ],
            ],
        ];
    }

    private function lessonStepsOfSalah(): array
    {
        return [
            'slug' => 'steps-of-salah',
            'title' => 'Steps of salah',
            'summary' => 'The movements and words of a single prayer, from start to finish.',
            'points' => 25,
            'content' => [
                ['type' => 'hero', 'eyebrow' => 'Your first prayer · Level 11', 'title' => 'Steps of salah', 'read_time' => '7 min read', 'has_video' => false, 'steps' => 7],
                ['type' => 'paragraph', 'lead' => true, 'text' => 'Every salah, no matter how many rakahs it has, is built from the same sequence of positions. Once you know the pattern, you can pray anywhere.'],
                ['type' => 'step', 'number' => 1, 'title' => 'Takbir', 'badge' => 'STANDING', 'text' => 'Face the Qiblah, raise your hands, and say "Allahu Akbar" to begin. This opens the prayer.'],
                ['type' => 'step', 'number' => 2, 'title' => 'Qiyam', 'badge' => 'STANDING', 'text' => 'Recite Surah Al-Fatihah, followed by another short surah or verses you know.'],
                ['type' => 'step', 'number' => 3, 'title' => 'Ruku', 'badge' => 'BOWING', 'text' => 'Bow with your back straight, hands on your knees, saying "Subhana Rabbiyal Azim" three times.'],
                ['type' => 'step', 'number' => 4, 'title' => 'Rising from ruku', 'badge' => 'STANDING', 'text' => 'Stand back up saying "Sami Allahu liman hamidah," then "Rabbana wa lakal hamd."'],
                ['type' => 'step', 'number' => 5, 'title' => 'Sujud', 'badge' => 'TWICE', 'text' => 'Prostrate with forehead, nose, palms, knees and toes touching the ground, saying "Subhana Rabbiyal A\'la" three times — done twice, with a short sitting pause between.'],
                ['type' => 'step', 'number' => 6, 'title' => 'Repeat for each rakah', 'badge' => 'VARIES', 'text' => 'A prayer has 2, 3, or 4 rakahs depending on which one it is. Each rakah repeats this same cycle.'],
                ['type' => 'step', 'number' => 7, 'title' => 'Tashahhud and salam', 'badge' => 'SITTING', 'text' => 'In the final sitting, recite the Tashahhud, then turn your head right then left saying "Assalamu alaikum wa rahmatullah" to end the prayer.'],
                ['type' => 'note', 'label' => 'Good to know', 'text' => "It's completely normal for your first prayers to feel slow and unfamiliar. Keep a translation nearby and it will feel natural within a few weeks."],
                ['type' => 'next', 'title' => 'Pray Fajr'],
            ],
            'questions' => [
                [
                    'question' => 'What opens every salah?',
                    'options' => ['Sujud', 'Takbir ("Allahu Akbar")', 'Tashahhud', 'Ruku'],
                    'correct_index' => 1,
                    'explanation' => 'Every prayer begins with the opening Takbir, raising the hands and saying "Allahu Akbar."'],
                [
                    'question' => 'How many times do you prostrate (sujud) in each rakah?',
                    'options' => ['Once', 'Twice', 'Three times', 'Four times'],
                    'correct_index' => 1,
                    'explanation' => 'Each rakah includes two prostrations, with a short sitting pause between them.',
                ],
                [
                    'question' => 'What ends the prayer?',
                    'options' => ['Ruku', 'The opening Takbir', 'The salam, turning right then left', 'Standing back up'],
                    'correct_index' => 2,
                    'explanation' => 'The prayer ends with the salam — turning the head to say "Assalamu alaikum" to each side.',
                ],
            ],
        ];
    }

    private function lessonPrayFajr(): array
    {
        return [
            'slug' => 'pray-fajr',
            'title' => 'Pray Fajr',
            'summary' => 'Put it all together: your first complete prayer.',
            'node_type' => 'boss',
            'points' => 40,
            'content' => [
                ['type' => 'hero', 'eyebrow' => 'Your first prayer · Level 12', 'title' => 'Pray Fajr', 'read_time' => '5 min read', 'has_video' => false, 'steps' => 0],
                ['type' => 'paragraph', 'lead' => true, 'text' => 'This is the moment everything so far has been building toward: your first complete Fajr prayer, from wudu to salam.'],
                ['type' => 'heading', 'text' => 'Before you start'],
                ['type' => 'list', 'items' => [
                    ['bold' => 'Make wudu.', 'text' => 'Follow the nine steps you learned in chapter two.'],
                    ['bold' => 'Face the Qiblah.', 'text' => 'Most prayer apps can point you toward Makkah.'],
                    ['bold' => 'Find a clean, quiet space.', 'text' => 'A prayer mat helps, but is not required.'],
                ]],
                ['type' => 'heading', 'text' => 'Fajr has two rakahs'],
                ['type' => 'paragraph', 'text' => 'Repeat the full cycle from "Steps of salah" twice, then finish with the Tashahhud and salam after the second rakah. Take your time — there is no rush.'],
                ['type' => 'quote', 'text' => "Whoever prays Fajr is under Allah's protection.", 'citation' => 'Sahih Muslim 657 (meaning)'],
                ['type' => 'note', 'label' => 'MashaAllah', 'text' => "Completing this level marks the end of New Muslim Journey's foundations. Keep going with How to pray for a deeper look at each prayer."],
            ],
            'questions' => [
                [
                    'question' => 'How many rakahs does Fajr have?',
                    'options' => ['Two', 'Three', 'Four', 'One'],
                    'correct_index' => 0,
                    'explanation' => 'Fajr is a two-rakah prayer.',
                ],
                [
                    'question' => 'What should you do before starting salah?',
                    'options' => ['Make wudu and face the Qiblah', 'Eat a meal', 'Wait until noon', 'Call a friend'],
                    'correct_index' => 0,
                    'explanation' => 'Valid wudu and facing the Qiblah are both required before beginning prayer.',
                ],
                [
                    'question' => 'What ends each rakah before moving to the next?',
                    'options' => ['Takbir', 'Two prostrations (sujud)', 'The salam', 'Qiyam only'],
                    'correct_index' => 1,
                    'explanation' => 'Each rakah closes with two prostrations before rising (or sitting for tashahhud) to continue.',
                ],
            ],
        ];
    }
}
