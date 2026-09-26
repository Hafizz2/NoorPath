<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Lesson;
use App\Models\Path;
use App\Models\User;
use App\Models\UserLessonProgress;
use App\Support\ImageOptimizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class JourneyAndImagesTest extends TestCase
{
    use RefreshDatabase;

    private function journey(string $slug, int $order): Lesson
    {
        $path = Path::create(['slug' => $slug, 'title' => ['en' => ucfirst($slug)], 'order' => $order, 'is_published' => true]);
        $level = $path->levels()->create(['slug' => "$slug-l", 'title' => ['en' => 'Level'], 'order' => 1, 'is_published' => true]);

        return $level->lessons()->create(['slug' => "$slug-lesson", 'title' => ['en' => "$slug lesson"], 'points' => 5, 'order' => 1, 'is_published' => true]);
    }

    public function test_a_finished_journey_points_to_the_next_one(): void
    {
        $first = $this->journey('faith', 1);
        $second = $this->journey('prayer', 2);
        $user = User::factory()->create(['phone' => '0911', 'city_id' => $this->cityId('Adama'), 'muslim_since' => today()]);

        $this->getJson('/api/v1/paths/'.$first->level->path_id)
            ->assertJsonPath('data.next_path.id', $second->level->path_id)
            ->assertJsonPath('data.next_path.title', 'Prayer');
        $this->getJson('/api/v1/paths/'.$second->level->path_id)->assertJsonPath('data.next_path', null);

        UserLessonProgress::create(['user_id' => $user->id, 'lesson_id' => $first->id, 'completed_at' => now()]);

        // The results screen compares this path_id with the lesson's own journey.
        $this->actingAs($user)->getJson('/api/v1/me/continue')
            ->assertJsonPath('data.id', $second->id)
            ->assertJsonPath('data.path_id', $second->level->path_id);
    }

    public function test_uploaded_photos_become_small_webp_capped_to_the_max_width(): void
    {
        $png = tempnam(sys_get_temp_dir(), 'img').'.png';
        $image = imagecreatetruecolor(3000, 2000);
        for ($i = 0; $i < 4000; $i++) { // noisy pixels → a realistically heavy PNG
            imagesetpixel($image, random_int(0, 2999), random_int(0, 1999), random_int(0, 0xFFFFFF));
        }
        imagepng($image, $png);

        $webp = ImageOptimizer::toWebp($png, 1600);

        $this->assertNotNull($webp);
        $this->assertLessThan(filesize($png), strlen($webp));
        $info = getimagesizefromstring($webp);
        $this->assertSame([1600, 1067], [$info[0], $info[1]]);
        $this->assertSame('image/webp', $info['mime']);
        $this->assertNull(ImageOptimizer::toWebp(__FILE__, 1600)); // not an image
    }

    public function test_existing_uploads_are_converted_and_every_reference_updated(): void
    {
        Storage::fake('public');
        $image = imagecreatetruecolor(2400, 1600);
        for ($i = 0; $i < 20000; $i++) {
            imagesetpixel($image, random_int(0, 2399), random_int(0, 1599), random_int(0, 0xFFFFFF));
        }
        ob_start();
        imagepng($image);
        Storage::disk('public')->put('lessons/media/old.png', ob_get_clean());
        Storage::disk('public')->put('announcements/old.png', Storage::disk('public')->get('lessons/media/old.png'));

        $lesson = $this->journey('faith', 1);
        $lesson->update(['content' => ['en' => [['type' => 'image', 'url' => 'lessons/media/old.png']]]]);
        $announcement = Announcement::create(['title' => ['en' => 'Hi'], 'body' => ['en' => 'Body'], 'image' => 'announcements/old.png', 'is_published' => true]);

        $this->artisan('noor:optimize-images')->assertSuccessful();

        $newUrl = $lesson->fresh()->getTranslation('content', 'en')[0]['url'];
        $this->assertStringEndsWith('.webp', $newUrl);
        Storage::disk('public')->assertExists($newUrl);
        Storage::disk('public')->assertMissing('lessons/media/old.png');
        $this->assertStringEndsWith('.webp', $announcement->fresh()->image);
        Storage::disk('public')->assertMissing('announcements/old.png');
    }
}
