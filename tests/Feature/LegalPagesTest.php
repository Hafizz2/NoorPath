<?php

namespace Tests\Feature;

use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** database/data/legal-pages.json → the public Privacy Policy and Terms pages (Play Store links). */
class LegalPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_refuses_to_import_with_a_value_left_empty(): void
    {
        $data = json_decode(file_get_contents(database_path('data/legal-pages.json')), true);
        $data['fill']['SUPPORT_EMAIL'] = '';
        $file = tempnam(sys_get_temp_dir(), 'pages').'.json';
        file_put_contents($file, json_encode($data, JSON_UNESCAPED_UNICODE));

        $this->artisan('rihla:import-pages', ['file' => $file])
            ->expectsOutputToContain('SUPPORT_EMAIL')
            ->assertFailed();
        @unlink($file);
        $this->assertSame(0, \App\Models\Page::where('slug', 'privacy')->count());
    }

    public function test_a_filled_file_publishes_privacy_and_terms(): void
    {
        $data = json_decode(file_get_contents(database_path('data/legal-pages.json')), true);
        $data['fill'] = array_map(fn ($value) => $value ?: 'FILLED', $data['fill']);
        $data['fill']['SUPPORT_EMAIL'] = 'help@example.org';
        $file = tempnam(sys_get_temp_dir(), 'pages').'.json';
        file_put_contents($file, json_encode($data, JSON_UNESCAPED_UNICODE));

        $this->artisan('rihla:import-pages', ['file' => $file])->assertSuccessful();
        // Running it again updates rather than duplicates.
        $this->artisan('rihla:import-pages', ['file' => $file])->assertSuccessful();
        @unlink($file);

        $this->assertSame(1, Page::where('slug', 'terms')->count());
        $this->assertSame('Terms of Use', Page::where('slug', 'terms')->first()->getTranslation('title', 'en'));

        $this->get('/privacy?locale=en')->assertOk()->assertSee('help@example.org')->assertSee('13 and over', false)->assertDontSee('{{');
        $this->get('/legal/terms?locale=en')->assertOk()->assertSee('Community rules')->assertDontSee('{{');
        $this->get('/privacy?locale=am')->assertOk()->assertSee('የግላዊነት ፖሊሲ');
    }
}
