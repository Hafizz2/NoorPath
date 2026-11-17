<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CitiesAndPasswordHelpTest extends TestCase
{
    use RefreshDatabase;

    public function test_signup_offers_the_city_list_in_amharic(): void
    {
        $this->assertGreaterThanOrEqual(30, City::count());

        $this->get('/app/register')
            ->assertOk()
            ->assertSee('name="city_id"', false)
            ->assertSee('አዲስ አበባ')
            ->assertSee('ድሬዳዋ')
            ->assertDontSee('name="city"', false);

        $this->getJson('/api/v1/cities')->assertOk()->assertJsonPath('data.0.name', 'አዲስ አበባ');
    }

    public function test_hidden_cities_cannot_be_chosen(): void
    {
        $hidden = City::create(['name' => ['am' => 'ሙከራ', 'en' => 'Test town'], 'is_active' => false]);

        $this->post('/app/register', [
            'name' => 'Amina', 'email' => 'amina@example.com', 'password' => 'password123', 'terms' => '1',
            'phone' => '0911223344', 'city_id' => $hidden->id, 'islam_amount' => 1, 'islam_unit' => 'years',
        ])->assertSessionHasErrors('city_id');

        $this->get('/app/register')->assertDontSee('ሙከራ');
    }

    public function test_accounts_without_a_city_are_asked_to_pick_one(): void
    {
        $user = User::factory()->create(['phone' => '0911', 'city_id' => null, 'muslim_since' => today()]);

        $this->actingAs($user)->get('/app/profile')->assertRedirect(route('profile.complete'));
        $this->actingAs($user)->get('/app/welcome/details')->assertOk()->assertSee('name="city_id"', false);
    }

    public function test_forgot_password_points_to_the_admin_on_telegram(): void
    {
        $this->get('/app/login')->assertSee(route('password.request'), false);

        $this->get('/app/forgot-password')
            ->assertOk()
            ->assertSee('https://t.me/hafiz_j3', false)
            ->assertSee('@hafiz_j3');
    }
}
