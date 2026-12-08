<?php

namespace Tests\Feature;

use App\Models\Path;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_app_speaks_amharic_by_default(): void
    {
        $this->get('/app/login')->assertOk()->assertSee(__('Welcome back', [], 'am'))->assertSee('lang="am"', false);
    }

    public function test_a_guest_can_switch_language(): void
    {
        $this->from('/app/login')->post('/app/locale', ['locale' => 'en'])->assertRedirect('/app/login');

        $this->get('/app/login')->assertSee('Welcome back')->assertSee('lang="en"', false);
    }

    public function test_a_signed_in_user_keeps_their_language_on_the_account(): void
    {
        $user = User::factory()->create(['locale' => 'am', 'phone' => '0911000000', 'city_id' => $this->cityId('Jimma'), 'muslim_since' => today()]);

        $this->actingAs($user)->from('/app/profile')->post('/app/locale', ['locale' => 'en'])->assertRedirect('/app/profile');

        $this->assertSame('en', $user->fresh()->locale);
    }

    public function test_unknown_languages_are_rejected(): void
    {
        $this->post('/app/locale', ['locale' => 'xx'])->assertSessionHasErrors('locale');
    }

    public function test_validation_errors_are_in_amharic_with_field_names(): void
    {
        $this->postJson('/api/v1/auth/register', [])
            ->assertJsonPath('errors.phone.0', 'ስልክ ቁጥር ያስፈልጋል።');

        $this->postJson('/api/v1/auth/register?locale=en', [])
            ->assertJsonPath('errors.phone.0', 'The phone field is required.');
    }

    public function test_content_follows_the_language_and_falls_back_to_english(): void
    {
        $path = Path::create(['slug' => 'p', 'title' => ['en' => 'Faith', 'am' => 'እምነት'], 'order' => 1, 'is_published' => true]);
        $level = $path->levels()->create(['slug' => 'l', 'title' => ['en' => 'Basics'], 'order' => 1, 'is_published' => true]);
        $lesson = $level->lessons()->create(['slug' => 'x', 'title' => ['en' => 'Wudu', 'am' => 'ውዱእ'], 'content' => ['en' => [['type' => 'heading', 'text' => 'Steps']]], 'points' => 5, 'order' => 1, 'is_published' => true]);

        $this->getJson('/api/v1/lessons/'.$lesson->id)
            ->assertJsonPath('data.title', 'ውዱእ')
            ->assertJsonPath('data.level.path.title', 'እምነት')
            ->assertJsonPath('data.level.title', 'Basics')          // no Amharic yet → English
            ->assertJsonPath('data.content.0.text', 'Steps');

        $this->getJson('/api/v1/lessons/'.$lesson->id.'?locale=en')->assertJsonPath('data.title', 'Wudu');
    }

    /** Fails when a page uses a line that lang/am.json doesn't translate yet. */
    public function test_every_ui_line_has_an_amharic_translation(): void
    {
        Artisan::call('noor:translations', ['locale' => 'am']);

        $this->assertStringContainsString('0 missing', Artisan::output());
    }
}
