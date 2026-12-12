<?php

namespace Tests\Feature;

use App\Models\Guide;
use App\Models\Path;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ApplyCoversTest extends TestCase
{
    use RefreshDatabase;

    public function test_covers_are_set_and_missing_guides_are_created(): void
    {
        Storage::fake('public');
        $hajj = Path::create(['slug' => 'path-06-hajj', 'title' => ['am' => 'ሐጅህ'], 'order' => 8, 'is_published' => true]);
        $salat = Guide::create(['slug' => 'guide-salat', 'category' => 'prayer', 'title' => ['am' => 'ተስተካክሏል'], 'order' => 1, 'is_published' => true]);

        $this->artisan('noor:apply-covers')->assertSuccessful();

        $cover = $hajj->fresh()->cover_image;
        $this->assertMatchesRegularExpression('#^paths/covers/path-06-hajj-[0-9a-f]{8}\.(webp|png)$#', $cover);
        Storage::disk('public')->assertExists($cover);

        // Existing guides keep their admin edits; only the cover changes.
        $this->assertSame('ተስተካክሏል', $salat->fresh()->getTranslation('title', 'am'));
        $this->assertNotNull($salat->fresh()->cover_image);

        // The new book guides are created from daily-guides.json.
        foreach (['guide-ghusl', 'guide-tayammum', 'guide-adhan'] as $slug) {
            $guide = Guide::where('slug', $slug)->firstOrFail();
            $this->assertNotEmpty($guide->getTranslation('content', 'am'));
            $this->assertNotNull($guide->cover_image);
        }

        // Re-running is safe: same file, nothing extra.
        $this->artisan('noor:apply-covers')->assertSuccessful();
        $this->assertSame($cover, $hajj->fresh()->cover_image);
        $this->assertCount(1, Storage::disk('public')->files('paths/covers'));
    }

    public function test_only_missing_keeps_existing_covers(): void
    {
        Storage::fake('public');
        $faith = Path::create(['slug' => 'path-01-faith', 'title' => ['am' => 'እምነትህ'], 'cover_image' => 'paths/covers/mine.webp', 'order' => 2, 'is_published' => true]);

        $this->artisan('noor:apply-covers --only-missing')->assertSuccessful();

        $this->assertSame('paths/covers/mine.webp', $faith->fresh()->cover_image);
    }
}
