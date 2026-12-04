<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AboutAndPickersTest extends TestCase
{
    use RefreshDatabase;

    public function test_about_us_is_admin_content_linked_from_login_and_profile(): void
    {
        $this->get('/app/login')->assertSee(route('about'), false)->assertSee('ስለ እኛ');

        $this->get('/app/about')->assertOk()->assertSee('ስለ እኛ')->assertSee('ኑር ፓዝ');

        Page::where('slug', 'about')->first()->update(['content' => ['am' => [['type' => 'paragraph', 'text' => 'አዲስ ጽሑፍ']]]]);
        $this->get('/app/about')->assertSee('አዲስ ጽሑፍ');

        $user = User::factory()->create(['phone' => '0911', 'city_id' => $this->cityId('Adama'), 'muslim_since' => today()]);
        $this->actingAs($user)->get('/app/profile')->assertSee(route('about'), false);

        $this->getJson('/api/v1/pages/about?locale=en')->assertOk()->assertJsonPath('data.title', 'About us');
    }

    public function test_pickers_replace_native_selects(): void
    {
        \App\Models\Setting::put('mentors_enabled', true);
        $user = User::factory()->create(['phone' => '0911', 'city_id' => $this->cityId('Adama'), 'muslim_since' => today()]);

        $this->get('/app/register')
            ->assertSee('noor-picker-trigger', false)
            ->assertDontSee('<select', false)
            // Regression: the options JSON must be HTML-escaped, or its quotes end the x-data="…" attribute.
            ->assertSee('noorPicker({ options: [{&quot;value&quot;', false);

        foreach (['/app/profile', '/app/mentors'] as $url) {
            $this->actingAs($user)->get($url)->assertSee('noor-picker-trigger', false)->assertDontSee('<select', false);
        }

        // The language picker still posts a normal form.
        $this->actingAs($user)->get('/app/profile')->assertSee('name="locale"', false);
    }
}
