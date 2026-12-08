<?php

namespace Tests\Feature;

use App\Models\ChecklistItem;
use App\Models\Guide;
use App\Models\Path;
use App\Models\SearchMiss;
use App\Models\SearchSynonym;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Smart search: the downloadable index, synonyms, and "searched but found nothing". */
class SearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_index_holds_published_lessons_guides_and_shared_tasks_only(): void
    {
        $path = Path::create(['slug' => 'p', 'title' => ['en' => 'Purity'], 'order' => 1, 'is_published' => true]);
        $level = $path->levels()->create(['slug' => 'l', 'title' => ['en' => 'Basics'], 'order' => 1, 'is_published' => true]);
        $lesson = $level->lessons()->create(['slug' => 'wudu', 'title' => ['en' => 'Wudu'], 'points' => 10, 'order' => 1, 'is_published' => true,
            'content' => ['en' => [['type' => 'paragraph', 'text' => 'Wash up to the elbows.'], ['type' => 'image', 'image' => 'images/noor/wudu.svg']]]]);
        $level->lessons()->create(['slug' => 'draft', 'title' => ['en' => 'Draft lesson'], 'points' => 10, 'order' => 2, 'is_published' => false]);
        Guide::create(['slug' => 'how-to-pray', 'category' => 'prayer', 'title' => ['en' => 'How to pray'], 'content' => ['en' => [['type' => 'step', 'title' => 'Stand', 'text' => 'Face the qibla']]], 'is_published' => true]);
        ChecklistItem::create(['slug' => 'fajr', 'type' => 'prayer', 'title' => ['en' => 'Fajr'], 'points' => 5, 'order' => 1, 'is_active' => true]);
        ChecklistItem::create(['slug' => 'mine', 'type' => 'habit', 'title' => ['en' => 'Call my mother'], 'points' => 5, 'order' => 2, 'is_active' => true, 'user_id' => User::factory()->create()->id]);

        $docs = collect($this->getJson('/api/v1/search/index')->assertOk()->json('docs'));

        $this->assertSame(['Wudu', 'How to pray', 'Fajr'], $docs->pluck('title')->all());
        $wudu = $docs->firstWhere('title', 'Wudu');
        $this->assertSame('/lessons/'.$lesson->id, $wudu['url']);
        // Text blocks are searchable by block number (for #b0 links); pictures are not text.
        $this->assertSame([[0, 'Wash up to the elbows.']], $wudu['s']);
        $this->assertStringContainsString('Face the qibla', json_encode($docs->firstWhere('title', 'How to pray')['s']));
    }

    public function test_synonyms_ship_with_the_index_and_changes_rebuild_it(): void
    {
        $synonyms = $this->getJson('/api/v1/search/index')->json('synonyms');
        $this->assertContains(['ሰላት', 'ሶላት', 'ሳላት', 'ሶላህ', 'prayer', 'pray', 'salah', 'salat'], $synonyms);

        SearchSynonym::create(['terms' => ['ኒያ', 'niyyah', 'intention']]);
        $this->assertContains(['ኒያ', 'niyyah', 'intention'], $this->getJson('/api/v1/search/index')->json('synonyms'));

        Guide::create(['slug' => 'new', 'category' => 'prayer', 'title' => ['en' => 'Brand new guide'], 'is_published' => true]);
        $this->assertContains('Brand new guide', collect($this->getJson('/api/v1/search/index')->json('docs'))->pluck('title'));
    }

    public function test_searches_that_find_nothing_are_counted_for_admins(): void
    {
        $this->postJson('/api/v1/search/misses', ['q' => '  Ghusl '])->assertNoContent();
        $this->postJson('/api/v1/search/misses', ['q' => 'ghusl'])->assertNoContent();
        $this->postJson('/api/v1/search/misses', ['q' => 'x'])->assertUnprocessable();

        $miss = SearchMiss::sole();
        $this->assertSame('ghusl', $miss->query);
        $this->assertSame(2, $miss->count);

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get('/admin/search-misses')->assertOk()->assertSee('ghusl');
        $this->actingAs($admin)->get('/admin/search-synonyms')->assertOk()->assertSee('ጁምዓ'); // newest group first
    }

    public function test_the_search_screen_opens_for_everyone(): void
    {
        $this->get('/app/search')->assertOk()->assertSee(__('Popular topics'));
        // The chat is switched off by default: its buttons open search instead.
        $this->get('/app')->assertSee('rihla:open-chat', false)->assertSee(__('Search'))->assertDontSee(__('Ask Rihla'));
        \App\Models\Setting::put('chat_enabled', true);
        $this->get('/app')->assertSee(__('Ask Rihla'));
    }
}
